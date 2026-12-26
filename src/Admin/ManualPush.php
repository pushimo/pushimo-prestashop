<?php
/**
 * Pushimo for PrestaShop
 *
 * @author    Pushimo <support@pushimo.com>
 * @copyright 2026 Pushimo
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

declare(strict_types=1);

namespace PrestaShop\Module\Pushimo\Admin;

use PrestaShop\Module\Pushimo\Config;
use PrestaShop\Module\Pushimo\Connection;
use PrestaShop\Module\Pushimo\Queue\Repository;
use PrestaShop\Module\Pushimo\Settings;
use Pushimo\Exception\PushimoException;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The "Send a push" tab: an employee writes a notification and it is sent right away.
 * The controller has checked the employee, the token and the "edit" right before send() runs.
 */
final class ManualPush
{
    public const EVENT = 'pushimo.manual';
    public const TODO = 'TODO';
    public const PRIORITIES = ['low', 'normal', 'high'];
    public const MAX = ['source' => 100, 'title' => 250, 'message' => 4000, 'url' => 2048, 'image_url' => 2048];

    private const MAX_PHONES = 20;
    private const PER_MINUTE = 20;
    private const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    public function __construct(private readonly View $view, private readonly Connection $connection = new Connection())
    {
    }

    /**
     * Plain text of the expected type and nothing else, whatever was posted.
     *
     * @param array<string, mixed> $raw
     *
     * @return array{source: string, title: string, message: string, url: string, image_url: string, priority: string, id: string, devices: list<string>, todo: bool}
     */
    public static function clean(array $raw): array
    {
        $text = static fn (string $name): string => \is_string($raw[$name] ?? null) && mb_check_encoding($raw[$name], 'UTF-8') ? $raw[$name] : '';
        $line = static fn (string $name): string => trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', strip_tags($text($name))));
        $message = str_replace(["\r\n", "\r"], "\n", strip_tags($text('message')));
        $devices = array_filter((array) ($raw['devices'] ?? []), static fn (mixed $id): bool => \is_string($id) && preg_match('/^dev_[0-9A-Z]{26}$/D', $id) === 1);

        return [
            'source' => $line('source'),
            'title' => $line('title'),
            'message' => trim((string) preg_replace('/[^\P{Cc}\n\t]+/u', '', $message)),
            'url' => trim($text('url')),
            'image_url' => trim($text('image_url')),
            'priority' => \in_array($raw['priority'] ?? '', self::PRIORITIES, true) ? (string) $raw['priority'] : 'normal',
            'id' => strtolower($text('id')),
            'devices' => array_values(array_unique($devices)),
            'todo' => !empty($raw['todo']),
        ];
    }

    /**
     * @param array{source: string, title: string, message: string, url: string, image_url: string, priority: string, id: string, devices: list<string>, todo: bool} $in from clean()
     *
     * @return array{ok: bool, text: string, plans?: bool}
     */
    public function send(array $in, int $idShop, int $idEmployee): array
    {
        $key = $this->connection->key();
        $problem = $key === null ? $this->t('Connect this shop to Pushimo first.') : $this->problem($in);
        if ($problem === null && Repository::count(self::EVENT, $idShop, 60) >= self::PER_MINUTE) {
            $problem = $this->t('That was a lot of pushes in a minute. Wait a moment, then try again.');
        }
        if ($key === null || $problem !== null) {
            return ['ok' => false, 'text' => (string) $problem];
        }

        $isTodo = $in['todo'] || strcasecmp($in['source'], self::TODO) === 0;
        $body = [
            'source' => $isTodo ? self::TODO : $in['source'],
            'title' => $in['title'],
            'priority' => $in['priority'],
            'metadata' => ['event' => self::EVENT, 'platform' => 'prestashop'],
        ];
        foreach (['message', 'url', 'image_url', 'devices'] as $name) {
            if ($in[$name]) {
                $body[$name] = $in[$name];
            }
        }
        // The same form sent twice (double click, or again after a timeout) is one push.
        $unique = sha1($in['id'] . '|' . json_encode($body));

        try {
            $sent = $this->connection->client($key)->send($body + ['dedupe_key' => 'manual-' . $unique]);
        } catch (PushimoException $e) {
            $this->connection->noteError($key, $e);
            Repository::add($idShop, self::EVENT, $in['title'], [], bin2hex(random_bytes(20)), 'failed', 0, $e->errorCode);

            return ['ok' => false, 'text' => $this->reason($e->errorCode), 'plans' => $e->errorCode === 'quota_exceeded'];
        }
        $this->connection->noteSuccess($key, $sent->quota);
        if (!$isTodo) {
            self::rememberSource($idShop, $idEmployee, $in['source']);
        }
        if ($isTodo && $sent->deduplicated && (int) $sent->devices === 0) {
            // The same open task is in the list already: nothing was sent and nothing is counted.
            return ['ok' => true, 'text' => $this->t('This task is already in your TODO list, so it was not added again.')];
        }
        Repository::add($idShop, self::EVENT, $in['title'], [], $unique, 'sent', 0, '', $sent->devices);

        return ['ok' => true, 'text' => $this->sentText($sent->devices, $isTodo)];
    }

    /** Phones that can be chosen: only the ones that receive notifications, or the push would go to every phone. */
    public function phones(): array
    {
        $on = array_filter($this->connection->account()['devices'] ?? [], static fn (array $d): bool => !empty($d['on']));

        return \array_slice(array_map(static fn (array $d): array => ['id' => (string) $d['id'], 'name' => (string) $d['name']], array_values($on)), 0, self::MAX_PHONES);
    }

    /** What this employee typed as the source last time, or the address of the shop. TODO is never kept. */
    public static function lastSource(int $idShop, int $idEmployee): string
    {
        $source = self::sources()[$idEmployee . '-' . $idShop] ?? '';

        return \is_string($source) && $source !== '' ? $source : self::shopAddress();
    }

    /** example.com: what the source starts with. */
    private static function shopAddress(): string
    {
        $host = (string) parse_url((string) \Context::getContext()->shop->getBaseURL(true), PHP_URL_HOST);

        return $host !== '' ? mb_substr((string) preg_replace('/^www\./', '', $host), 0, self::MAX['source']) : (new Settings())->source();
    }

    public static function newId(): string
    {
        $b = random_bytes(16);
        $b[6] = \chr(\ord($b[6]) & 0x0F | 0x40);
        $b[8] = \chr(\ord($b[8]) & 0x3F | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    /** @param array<string, mixed> $in */
    private function problem(array $in): ?string
    {
        if (preg_match(self::UUID, $in['id']) !== 1) {
            return $this->t('This page was open for too long. Please send it again.');
        }
        if ($in['title'] === '') {
            return $this->t('Write a title.');
        }
        if ($in['source'] === '' && !$in['todo']) {
            return $this->t('Write a source.');
        }
        $labels = ['source' => $this->t('Source'), 'title' => $this->t('Title'), 'message' => $this->t('Message'), 'url' => $this->t('Link'), 'image_url' => $this->t('Image link')];
        foreach (self::MAX as $name => $max) {
            if (mb_strlen($in[$name]) > $max) {
                return $this->t('%field% is too long: %count% characters at most.', ['%field%' => $labels[$name], '%count%' => $max]);
            }
        }
        if ($in['url'] !== '' && !self::isUrl($in['url'], ['http', 'https'])) {
            return $this->t('The link must be a full address that starts with https:// or http://.');
        }
        if ($in['image_url'] !== '' && !self::isUrl($in['image_url'], ['https'])) {
            return $this->t('The image link must be a full address that starts with https://.');
        }
        // A phone that is gone must not turn into "all phones".
        if (\count($in['devices']) > self::MAX_PHONES || array_diff($in['devices'], array_column($this->phones(), 'id'))) {
            return $this->t('One of the chosen phones is no longer linked. Choose the phones again.');
        }

        return null;
    }

    /** @param string[] $schemes */
    private static function isUrl(string $url, array $schemes): bool
    {
        $parts = parse_url($url);

        return \is_array($parts) && !empty($parts['host']) && \in_array(strtolower($parts['scheme'] ?? ''), $schemes, true)
            && !isset($parts['user']) && !isset($parts['pass']) && preg_match('/[\s<>"\p{Cc}]/u', $url) === 0;
    }

    private function sentText(?int $devices, bool $isTodo): string
    {
        if ($devices === 0) {
            return $this->t('Pushimo accepted your push, but no phone is linked yet. Install the Pushimo app and enter your User Key in it.');
        }
        $many = ['%count%' => (int) $devices];
        if ((int) $devices <= 1) {
            return $isTodo ? $this->t('Your task is on its way to the TODO list on 1 phone.') : $this->t('Your push is on its way to 1 phone.');
        }

        return $isTodo ? $this->t('Your task is on its way to the TODO list on %count% phones.', $many) : $this->t('Your push is on its way to %count% phones.', $many);
    }

    private function reason(string $code): string
    {
        return match ($code) {
            'rate_limited' => $this->t('Too many pushes in a short time. Wait a minute, then try again.'),
            'timeout' => $this->t('Pushimo did not answer in time. Send it again: the same push is never delivered twice.'),
            default => $this->view->error($code),
        };
    }

    private static function rememberSource(int $idShop, int $idEmployee, string $source): void
    {
        $sources = self::sources();
        $id = $idEmployee . '-' . $idShop;
        if (($sources[$id] ?? '') === $source) {
            return;
        }
        unset($sources[$id]);
        $sources = \array_slice($sources, -199, null, true) + [$id => $source];
        \Configuration::updateGlobalValue(Config::SOURCES, json_encode($sources, JSON_HEX_TAG));
    }

    /** @return array<string, mixed> */
    private static function sources(): array
    {
        $sources = json_decode((string) \Configuration::getGlobalValue(Config::SOURCES), true);

        return \is_array($sources) ? $sources : [];
    }

    /** @param array<string, mixed> $parameters */
    private function t(string $id, array $parameters = []): string
    {
        return $this->view->t($id, $parameters);
    }
}
