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
use PrestaShop\Module\Pushimo\Event\Catalog;
use PrestaShop\Module\Pushimo\Queue\Repository;
use PrestaShop\Module\Pushimo\Settings;

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Prepares everything the templates show. */
final class View
{
    private const PER_PAGE = 20;

    public function __construct(private readonly \Pushimo $module, private readonly Connection $connection = new Connection())
    {
    }

    /** @return array<string, mixed> */
    public function page(): array
    {
        $context = \Context::getContext();
        $settings = new Settings();
        $history = $this->history('all', 1);

        return $this->status() + [
            'links' => array_map([Config::class, 'link'], array_combine($names = ['keys', 'dashboard', 'user_key', 'app', 'docs', 'pricing', 'support'], $names)),
            'sections' => $this->sections($settings),
            'options' => $settings->all(),
            'statuses' => $this->statuses($settings),
            'devices' => $this->devices($settings),
            'hours' => $this->hours(),
            'currency' => (new \Currency((int) \Configuration::get('PS_CURRENCY_DEFAULT')))->iso_code,
            'shop_name' => (string) \Configuration::get('PS_SHOP_NAME'),
            'shop_scope' => \Shop::isFeatureActive() ? $this->scope() : '',
            'history' => $history,
            'recent' => \array_slice($history['rows'], 0, 5),
            'cron_url' => $context->link->getModuleLink('pushimo', 'cron', ['token' => (string) \Configuration::getGlobalValue(Config::TOKEN)], true),
            'version' => $this->module->version,
        ];
    }

    /** @return array<string, mixed> the part that changes when the account is refreshed */
    public function status(): array
    {
        $connected = $this->connection->isConnected();
        $readable = $this->connection->key() !== null;
        $account = $this->connection->account() ?? [];
        $pause = $connected && !$readable ? 'unreadable' : $this->connection->pause();
        $limit = (int) ($account['limit'] ?? 0);
        $used = (int) ($account['used'] ?? 0);
        $devices = $account['devices'] ?? [];

        return [
            'connected' => $connected,
            'pause' => $pause,
            'pause_text' => $pause === null ? '' : $this->error($pause),
            'key_hint' => $this->connection->hint(),
            'account' => $account,
            'limit' => $limit,
            'used' => $used,
            'percent' => $limit > 0 ? min(100, (int) round($used * 100 / $limit)) : 0,
            'reset' => empty($account['reset']) ? '' : \Tools::displayDate(date('Y-m-d H:i:s', (int) $account['reset'])),
            'phones' => \count(array_filter($devices, static fn (array $d): bool => !empty($d['on']))),
            // Right after setup the owner links a phone and comes back: look again soon.
            'stale' => $readable && time() - (int) ($account['checked'] ?? 0) > ($devices ? 600 : 10),
            'events_on' => (new Settings())->countOn(),
        ];
    }

    /** @return array{rows: list<array<string, mixed>>, page: int, pages: int, total: int, status: string} */
    public function history(string $status, int $page): array
    {
        $page = max(1, $page);
        $result = Repository::history(\Shop::getContextListShopID(), $status, $page, self::PER_PAGE);
        $labels = $this->labels();
        $rows = [];
        foreach ($result['rows'] as $row) {
            $waiting = $row['status'] === 'queued' || $row['status'] === 'sending';
            $rows[] = [
                'id' => (int) $row['id_notification'],
                'title' => (string) $row['title'],
                'icon' => Catalog::EVENTS[$row['event']]['icon'] ?? 'bell',
                'event' => $labels[$row['event']]['label'] ?? $this->t('Test notification'),
                'status' => $waiting ? 'waiting' : (string) $row['status'],
                'detail' => $this->detail($row, $waiting),
                'date' => \Tools::displayDate(date('Y-m-d H:i:s', (int) $row['created_at']), true),
                'can_retry' => $row['status'] === 'failed' && $row['can_retry'],
            ];
        }

        return ['rows' => $rows, 'page' => $page, 'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)), 'total' => $result['total'], 'status' => $status];
    }

    /** Plain sentence for an error or pause reason. */
    public function error(string $code): string
    {
        return match ($code) {
            'user_key' => $this->t('This is your User Key. It links your phone in the Pushimo app. Paste an API key here: it starts with pak_live_.'),
            'invalid_key' => $this->t('This does not look like an API key. It starts with pak_live_ and you can copy it from your Pushimo dashboard.'),
            'invalid_api_key', 'api_key_revoked', 'auth' => $this->t('Pushimo does not accept this API key any more. Connect again to resume notifications. Your settings are kept.'),
            'unreadable' => $this->t('The saved key cannot be read, often because the shop was moved to another server. Connect again. Your settings are kept.'),
            'account_suspended', 'suspended' => $this->t('This Pushimo account is locked. Please contact Pushimo support.'),
            'quota_exceeded', 'quota' => $this->t('You have reached the monthly limit of your Pushimo plan. Notifications start again when it resets, or right after an upgrade.'),
            'api_key_limit_reached' => $this->t('Your Pushimo plan has no free API key left. Delete an old key in your Pushimo dashboard, then connect again.'),
            'access_denied' => $this->t('The connection was canceled. Nothing was changed.'),
            'invalid_code', 'invalid_token' => $this->t('This connection request has expired. Please click Connect to Pushimo again.'),
            'rate_limited' => $this->t('Too many attempts. Please wait a minute and try again.'),
            'timeout', 'connection_error' => $this->t('Your server could not reach Pushimo. Check its internet connection or firewall and try again.'),
            'shared_key' => $this->t('This shop uses the connection of all your shops. Choose "All shops" at the top of the page to disconnect.'),
            'not_connected' => $this->t('This shop was not connected.'),
            'too_old' => $this->t('Not sent within 24 hours.'),
            default => $this->t('Pushimo could not complete the request (%code%). Please try again.', ['%code%' => $code]),
        };
    }

    public function t(string $id, array $parameters = []): string
    {
        return $this->module->translate($id, $parameters);
    }

    /** @return array<string, array{label: string, text: string}> */
    private function labels(): array
    {
        return [
            'order.new' => ['label' => $this->t('New order'), 'text' => $this->t('A customer places an order.')],
            'order.payment_error' => ['label' => $this->t('Payment problem'), 'text' => $this->t('The payment of an order fails.')],
            'order.status' => ['label' => $this->t('Order status change'), 'text' => $this->t('An order moves to one of the statuses you choose.')],
            'order.refund' => ['label' => $this->t('Refund'), 'text' => $this->t('A full or partial refund is created.')],
            'order.return' => ['label' => $this->t('Return request'), 'text' => $this->t('A customer asks to return a product.')],
            'customer.new' => ['label' => $this->t('New customer'), 'text' => $this->t('A customer creates an account.')],
            'customer.message' => ['label' => $this->t('Customer message'), 'text' => $this->t('A customer writes through the contact form or about an order.')],
            'customer.newsletter' => ['label' => $this->t('Newsletter sign-up'), 'text' => $this->t('Someone subscribes to your newsletter.')],
            'stock.out' => ['label' => $this->t('Out of stock'), 'text' => $this->t('A product or combination sells out.')],
            'stock.low' => ['label' => $this->t('Low stock'), 'text' => $this->t('A product or combination is almost sold out.')],
            'report.daily' => ['label' => $this->t('Daily summary'), 'text' => $this->t('Paid orders, sales and new customers of the day before.')],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function sections(Settings $settings): array
    {
        $sections = [
            'orders' => $this->t('Orders'),
            'customers' => $this->t('Customers'),
            'catalog' => $this->t('Stock'),
            'reports' => $this->t('Reports'),
        ];
        $labels = $this->labels();
        $out = [];
        foreach ($sections as $id => $title) {
            $events = [];
            foreach (Catalog::EVENTS as $key => $event) {
                if ($event['section'] === $id) {
                    $events[] = ['key' => $key, 'icon' => $event['icon'], 'on' => $settings->isOn($key), 'high' => $event['priority'] === 'high'] + $labels[$key];
                }
            }
            $out[] = ['id' => $id, 'title' => $title, 'events' => $events];
        }

        return $out;
    }

    /** @return list<array{id: int, name: string, color: string, on: bool}> */
    private function statuses(Settings $settings): array
    {
        $chosen = $settings->statuses();
        $out = [];
        foreach (\OrderState::getOrderStates((int) \Context::getContext()->language->id) as $state) {
            if ((int) $state['id_order_state'] === (int) \Configuration::get('PS_OS_ERROR')) {
                continue; // Has its own event: "Payment problem".
            }
            $color = (string) $state['color'];
            $out[] = [
                'id' => (int) $state['id_order_state'],
                'name' => (string) $state['name'],
                'color' => preg_match('/^#[0-9a-fA-F]{3,8}$/', $color) === 1 ? $color : '#8A8F98',
                'on' => \in_array((int) $state['id_order_state'], $chosen, true),
            ];
        }

        return $out;
    }

    /** @return list<array{id: string, name: string, on: bool}> */
    private function devices(Settings $settings): array
    {
        $out = [];
        foreach ($this->connection->account()['devices'] ?? [] as $device) {
            $out[] = ['id' => (string) $device['id'], 'name' => (string) $device['name'], 'on' => \in_array($device['id'], $settings->get('devices'), true)];
        }

        return $out;
    }

    /** @return array<int, string> */
    private function hours(): array
    {
        $hours = [];
        for ($h = 0; $h < 24; ++$h) {
            $hours[$h] = \sprintf('%02d:00', $h);
        }

        return $hours;
    }

    /** @param array<string, mixed> $row */
    private function detail(array $row, bool $waiting): string
    {
        if ($row['status'] === 'sent') {
            return match (true) {
                $row['devices'] === null => '',
                (int) $row['devices'] === 0 => $this->t('No phone linked'),
                (int) $row['devices'] === 1 => $this->t('1 device'),
                default => $this->t('%count% devices', ['%count%' => (int) $row['devices']]),
            };
        }
        if ($waiting) {
            return $row['error'] === ''
                ? ((int) $row['next_attempt'] > time() ? $this->t('Quiet hours, until %time%', ['%time%' => date('H:i', (int) $row['next_attempt'])]) : $this->t('Sending now'))
                : $this->t('Next try at %time%', ['%time%' => date('H:i', (int) $row['next_attempt'])]);
        }

        return $this->error((string) $row['error']);
    }

    private function scope(): string
    {
        $context = \Context::getContext();

        return match (\Shop::getContext()) {
            \Shop::CONTEXT_SHOP => (string) $context->shop->name,
            \Shop::CONTEXT_GROUP => (string) $context->shop->getGroup()->name,
            default => $this->t('All shops'),
        };
    }
}
