<?php
/**
 * Pushimo for PrestaShop
 *
 * @author    Pushimo <support@pushimo.com>
 * @copyright 2026 Pushimo
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

declare(strict_types=1);

namespace PrestaShop\Module\Pushimo\Event;

use PrestaShop\Module\Pushimo\Config;
use PrestaShop\Module\Pushimo\Connection;
use PrestaShop\Module\Pushimo\Queue\Deferred;
use PrestaShop\Module\Pushimo\Queue\Repository;
use PrestaShop\Module\Pushimo\Settings;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Puts a notification in the queue. It never calls the API itself, so a customer
 * placing an order never waits for Pushimo.
 */
final class Notifier
{
    /** Notifications of one kind sent one by one during a single request. The rest becomes one summary. */
    private const BURST = 5;

    /** Limit per hour for events that can repeat a lot. New orders are never limited. */
    private const HOURLY = 60;

    /** @var array<string, int> */
    private static array $count = [];
    /** @var array<string, array{message: Message, more: int}> */
    private static array $overflow = [];

    public function __construct(private readonly \Pushimo $module)
    {
    }

    public function push(Message $message): void
    {
        $settings = new Settings($message->idShop);
        $connection = new Connection();
        if (!$settings->isOn($message->event) || !$connection->isConnected($message->idShop)) {
            return;
        }

        if (Catalog::EVENTS[$message->event]['group']) {
            $slot = $message->event . ':' . $message->idShop;
            self::$count[$slot] = (self::$count[$slot] ?? 0) + 1;
            if (self::$count[$slot] > self::BURST) {
                self::$overflow[$slot] = ['message' => $message, 'more' => (self::$overflow[$slot]['more'] ?? 0) + 1];
                Deferred::schedule($this->module);

                return;
            }
            if (Repository::countLastHour($message->event, $message->idShop) >= self::HOURLY) {
                return;
            }
        }
        $this->queue($message, $settings, $connection);
    }

    /** Called once at the end of the request: "and 40 more" for bulk actions and imports. */
    public function flush(): void
    {
        $waiting = self::$overflow;
        self::$overflow = [];
        self::$count = [];
        foreach ($waiting as $item) {
            $last = $item['message'];
            $text = new Text($this->module, $last->idShop);
            $this->queue(
                new Message(
                    $last->event,
                    $last->idShop,
                    $text->trans('%count% more alerts of the same kind', ['%count%' => $item['more']]),
                    $text->trans('Latest: %title%', ['%title%' => $last->title]),
                    'burst:' . bin2hex(random_bytes(6))
                ),
                new Settings($last->idShop),
                new Connection()
            );
        }
    }

    private function queue(Message $message, Settings $settings, Connection $connection): void
    {
        $priority = Catalog::EVENTS[$message->event]['priority'];
        $unique = sha1(\Configuration::getGlobalValue(Config::UUID) . '|' . $message->idShop . '|' . $message->event . '|' . $message->unique);
        $payload = [
            'source' => $settings->source(),
            'title' => Message::line($message->title, 250),
            'message' => Message::line($message->text, 1000),
            'priority' => $priority,
            'metadata' => ['event' => $message->event, 'platform' => 'prestashop'],
            'dedupe_key' => $unique,
        ];
        if ($payload['message'] === '') {
            unset($payload['message']);
        }
        if ($settings->get('devices')) {
            $payload['devices'] = $settings->get('devices');
        }

        // The monthly limit is reached: keep a trace in the history, do not call the API.
        if ($connection->pause($message->idShop) === 'quota') {
            Repository::add($message->idShop, $message->event, $payload['title'], [], $unique, 'blocked', 0, 'quota_exceeded');

            return;
        }

        $wait = $settings->quietUntil($priority);
        $at = $wait ?? time();
        if (!Repository::add($message->idShop, $message->event, $payload['title'], $payload, $unique, 'queued', $at)) {
            return; // Already queued or sent.
        }
        // Safety net: if this request dies before sending, the next visit after this time sends it.
        Deferred::remindAt($wait ?? time() + 60);
        if ($wait === null) {
            Deferred::schedule($this->module);
        }
    }
}
