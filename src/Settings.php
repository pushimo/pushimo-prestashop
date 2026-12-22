<?php
/**
 * Pushimo for PrestaShop
 *
 * @author    Pushimo <support@pushimo.com>
 * @copyright 2026 Pushimo
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

declare(strict_types=1);

namespace PrestaShop\Module\Pushimo;

use PrestaShop\Module\Pushimo\Event\Catalog;

if (!defined('_PS_VERSION_')) {
    exit;
}

/** The store owner's choices for one shop. Values are checked when saved and when read. */
final class Settings
{
    /** @var array<string, bool> */
    private array $events;
    /** @var array<string, mixed> */
    private array $options;

    public function __construct(private readonly ?int $idShop = null)
    {
        $events = $this->read(Config::EVENTS);
        $this->events = [];
        foreach (Catalog::EVENTS as $key => $event) {
            $this->events[$key] = isset($events[$key]) ? (bool) $events[$key] : $event['default'];
        }
        $this->options = self::clean($this->read(Config::OPTIONS) + self::defaults());
    }

    public function isOn(string $event): bool
    {
        return $this->events[$event] ?? false;
    }

    public function get(string $option): mixed
    {
        return $this->options[$option];
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->options;
    }

    public function countOn(): int
    {
        return \count(array_filter($this->events));
    }

    public function setEvent(string $event, bool $on): void
    {
        $this->events[$event] = $on;
        \Configuration::updateValue(Config::EVENTS, json_encode($this->events));
    }

    /** @param array<string, mixed> $values */
    public function save(array $values): void
    {
        $this->options = self::clean($values + $this->options);
        \Configuration::updateValue(Config::OPTIONS, json_encode($this->options));
    }

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        return [
            'source' => '',
            'min_total' => 0.0,
            'statuses' => null,
            'low_stock' => 5,
            'customer_details' => false,
            'devices' => [],
            'quiet' => false,
            'quiet_from' => 22,
            'quiet_to' => 7,
            'summary_hour' => 8,
        ];
    }

    /** Order statuses that notify until the store owner picks their own: paid, delivered, canceled. */
    public static function defaultStatuses(): array
    {
        return array_values(array_filter(array_map(
            static fn (string $name): int => (int) \Configuration::getGlobalValue($name),
            ['PS_OS_PAYMENT', 'PS_OS_DELIVERED', 'PS_OS_CANCELED']
        )));
    }

    /**
     * @param array<string, mixed> $v
     *
     * @return array<string, mixed>
     */
    public static function clean(array $v): array
    {
        $hour = static fn (mixed $h): int => max(0, min(23, (int) $h));
        $devices = array_filter((array) $v['devices'], static fn (mixed $id): bool => \is_string($id) && preg_match('/^dev_[0-9A-Z]{26}$/', $id) === 1);

        return [
            'source' => mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $v['source'])) ?? ''), 0, 100),
            'min_total' => round(max(0.0, min(99999999.0, (float) $v['min_total'])), 2),
            'statuses' => $v['statuses'] === null ? null : array_values(array_unique(array_filter(array_map('intval', (array) $v['statuses'])))),
            'low_stock' => max(0, min(100000, (int) $v['low_stock'])),
            'customer_details' => (bool) $v['customer_details'],
            'devices' => \array_slice(array_values(array_unique($devices)), 0, 20),
            'quiet' => (bool) $v['quiet'],
            'quiet_from' => $hour($v['quiet_from']),
            'quiet_to' => $hour($v['quiet_to']),
            'summary_hour' => $hour($v['summary_hour']),
        ];
    }

    /** @return int[] */
    public function statuses(): array
    {
        return $this->options['statuses'] ?? self::defaultStatuses();
    }

    /** Name shown as the sender in the Pushimo app. */
    public function source(): string
    {
        $name = $this->options['source'] !== '' ? $this->options['source'] : (string) $this->configuration('PS_SHOP_NAME');

        return mb_substr(trim($name) !== '' ? trim($name) : 'PrestaShop', 0, 100);
    }

    /** End of the quiet hours when a notification has to wait, or null to send it now. */
    public function quietUntil(string $priority, ?\DateTimeImmutable $now = null): ?int
    {
        $from = $this->options['quiet_from'];
        $to = $this->options['quiet_to'];
        if (!$this->options['quiet'] || $from === $to || $priority === 'high') {
            return null;
        }
        $now ??= new \DateTimeImmutable();
        $hour = (int) $now->format('G');
        $quiet = $from < $to ? ($hour >= $from && $hour < $to) : ($hour >= $from || $hour < $to);
        if (!$quiet) {
            return null;
        }
        $end = $now->setTime($to, 0);

        return ($end <= $now ? $end->modify('+1 day') : $end)->getTimestamp();
    }

    /** @return array<string, mixed> */
    private function read(string $name): array
    {
        $value = json_decode((string) $this->configuration($name), true);

        return \is_array($value) ? $value : [];
    }

    private function configuration(string $name): mixed
    {
        return $this->idShop === null ? \Configuration::get($name) : \Configuration::get($name, null, null, $this->idShop);
    }
}
