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

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Every event the module can notify about. Texts are in Admin\View::events(). */
final class Catalog
{
    /**
     * group    the event may happen many times at once (imports, bulk actions): after a few,
     *          the rest is sent as one summary, and an hourly limit applies.
     */
    public const EVENTS = [
        'order.new' => ['section' => 'orders', 'icon' => 'bag', 'default' => true, 'priority' => 'high', 'group' => false],
        'order.payment_error' => ['section' => 'orders', 'icon' => 'card', 'default' => true, 'priority' => 'high', 'group' => false],
        'order.status' => ['section' => 'orders', 'icon' => 'refresh', 'default' => true, 'priority' => 'normal', 'group' => true],
        'order.refund' => ['section' => 'orders', 'icon' => 'undo', 'default' => true, 'priority' => 'normal', 'group' => true],
        'order.return' => ['section' => 'orders', 'icon' => 'box', 'default' => true, 'priority' => 'normal', 'group' => true],
        'customer.new' => ['section' => 'customers', 'icon' => 'user', 'default' => true, 'priority' => 'normal', 'group' => true],
        'customer.message' => ['section' => 'customers', 'icon' => 'message', 'default' => true, 'priority' => 'normal', 'group' => true],
        'customer.newsletter' => ['section' => 'customers', 'icon' => 'mail', 'default' => false, 'priority' => 'low', 'group' => true],
        'stock.out' => ['section' => 'catalog', 'icon' => 'alert', 'default' => true, 'priority' => 'high', 'group' => true],
        'stock.low' => ['section' => 'catalog', 'icon' => 'chart-down', 'default' => true, 'priority' => 'normal', 'group' => true],
        'report.daily' => ['section' => 'reports', 'icon' => 'calendar', 'default' => false, 'priority' => 'normal', 'group' => false],
    ];
}
