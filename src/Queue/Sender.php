<?php
/**
 * Pushimo for PrestaShop
 *
 * @author    Pushimo <support@pushimo.com>
 * @copyright 2026 Pushimo
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

declare(strict_types=1);

namespace PrestaShop\Module\Pushimo\Queue;

use PrestaShop\Module\Pushimo\Config;
use PrestaShop\Module\Pushimo\Connection;
use PrestaShop\Module\Pushimo\DailySummary;
use PrestaShop\Module\Pushimo\Event\Notifier;
use Pushimo\Exception\PushimoException;

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Sends waiting notifications with the Pushimo PHP SDK and decides what to do with errors. */
final class Sender
{
    /** Seconds to wait after each failed attempt: 1 min, 5 min, 30 min, 2 h, 6 h. */
    private const BACKOFF = [60, 300, 1800, 7200, 21600];

    /** An alert older than this is not useful any more. */
    private const MAX_AGE = 86400;

    /** Pushimo is busy or cannot be reached: the rest of the queue waits until this time. */
    private int $holdUntil = 0;

    public function __construct(private readonly \Pushimo $module, private readonly Connection $connection = new Connection())
    {
    }

    /** @return array{sent: int, waiting: int, failed: int} */
    public function run(int $seconds = 25): array
    {
        // Other visits do not start a second run in the meantime.
        \Configuration::updateGlobalValue(Config::NEXT_RUN, time() + 120);
        $result = ['sent' => 0, 'waiting' => 0, 'failed' => 0];
        $stopAt = microtime(true) + $seconds;

        $summary = new DailySummary($this->module);
        $summary->queueDue();
        (new Notifier($this->module))->flush();

        do {
            $rows = Repository::claim(10);
            foreach ($rows as $row) {
                if ($this->holdUntil > 0 || microtime(true) >= $stopAt) {
                    Repository::retry((int) $row['id_notification'], (int) $row['attempts'], max(time(), $this->holdUntil), (string) $row['error']);
                    ++$result['waiting'];
                    continue;
                }
                ++$result[$this->send($row, $seconds < 10)];
            }
        } while ($rows && $this->holdUntil === 0 && microtime(true) < $stopAt);

        if (random_int(1, 20) === 1) {
            Repository::trim();
        }
        $next = array_filter([Repository::nextAttempt(), $summary->next()]);
        \Configuration::updateGlobalValue(Config::NEXT_RUN, $next ? max(time() + 5, min($next)) : 0);

        return $result;
    }

    /** @param array<string, mixed> $row */
    private function send(array $row, bool $quick): string
    {
        $id = (int) $row['id_notification'];
        $idShop = (int) $row['id_shop'];
        $payload = json_decode((string) $row['payload'], true);
        $key = $this->connection->key($idShop);
        if (!\is_array($payload) || $key === null) {
            Repository::finish($id, 'failed', 'not_connected');

            return 'failed';
        }
        if (time() - (int) $row['created_at'] > self::MAX_AGE) {
            Repository::finish($id, 'failed', (string) $row['error'] !== '' ? (string) $row['error'] : 'too_old');

            return 'failed';
        }
        $pause = $this->connection->pause($idShop);
        if ($pause === 'quota') {
            Repository::finish($id, 'blocked', 'quota_exceeded');

            return 'failed';
        }

        try {
            $sent = $this->connection->client($key, $quick)->send($payload);
        } catch (PushimoException $e) {
            return $this->failed($row, $key, $e);
        }
        Repository::sent($id, $sent->devices);
        $this->connection->noteSuccess($key, $sent->quota);

        return 'sent';
    }

    /** @param array<string, mixed> $row */
    private function failed(array $row, string $key, PushimoException $e): string
    {
        $id = (int) $row['id_notification'];
        $reason = $this->connection->noteError($key, $e);
        if ($reason === 'quota') {
            Repository::finish($id, 'blocked', $e->errorCode);

            return 'failed';
        }
        if ($reason !== null) {
            // The key does not work: keep the alert and try again once the owner has reconnected.
            Repository::retry($id, (int) $row['attempts'], time() + 3600, $e->errorCode);

            return 'waiting';
        }
        $status = $e->httpStatus;
        $temporary = $status === null ? !$e instanceof \Pushimo\Exception\ValidationException : ($status === 409 || $status === 429 || $status >= 500);
        $attempts = (int) $row['attempts'] + 1;
        if (!$temporary || $attempts > \count(self::BACKOFF)) {
            Repository::finish($id, 'failed', $e->errorCode);

            return 'failed';
        }
        if ($status === 429) {
            // Not an error of this notification: wait as long as asked, without using up its attempts.
            $this->holdUntil = time() + max(5, min(3600, $e->retryAfter ?? 60));
            Repository::retry($id, (int) $row['attempts'], $this->holdUntil, $e->errorCode);

            return 'waiting';
        }
        if ($status === null) {
            $this->holdUntil = time() + 60;
        }
        Repository::retry($id, $attempts, time() + max(self::BACKOFF[$attempts - 1], min(3600, (int) $e->retryAfter)), $e->errorCode);

        return 'waiting';
    }
}
