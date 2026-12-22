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

use PrestaShop\Module\Pushimo\Event\Message;
use PrestaShop\Module\Pushimo\Event\Notifier;
use PrestaShop\Module\Pushimo\Event\Text;

if (!defined('_PS_VERSION_')) {
    exit;
}

/** "Yesterday: 12 orders, 840 €", once a day at the chosen hour. */
final class DailySummary
{
    public function __construct(private readonly \Pushimo $module)
    {
    }

    public function queueDue(): void
    {
        foreach ($this->shops() as $idShop => $hour) {
            if ((int) date('G') < $hour) {
                continue;
            }
            $day = date('Y-m-d', strtotime('yesterday'));
            // Remembered per shop, so the numbers are read once a day and not on every run.
            if (\Configuration::get(Config::SUMMARY_DAY, null, null, $idShop) === $day) {
                continue;
            }
            \Configuration::updateValue(Config::SUMMARY_DAY, $day, false, (int) \Shop::getGroupFromShop($idShop), $idShop);
            (new Notifier($this->module))->push($this->message($idShop, $day));
        }
    }

    /** Next time a summary is due, or null when nobody asked for one. */
    public function next(): ?int
    {
        $next = null;
        foreach ($this->shops() as $hour) {
            $at = (new \DateTimeImmutable('today'))->setTime($hour, 0);
            $at = $at->getTimestamp() <= time() ? $at->modify('+1 day') : $at;
            $next = min($next ?? \PHP_INT_MAX, $at->getTimestamp());
        }

        return $next;
    }

    private function message(int $idShop, string $day): Message
    {
        $between = ' BETWEEN \'' . pSQL($day) . ' 00:00:00\' AND \'' . pSQL($day) . ' 23:59:59\' AND `id_shop` = ' . $idShop;
        $db = \Db::getInstance();
        $orders = $db->getRow(
            'SELECT COUNT(*) AS `orders`, COALESCE(SUM(`total_paid_tax_incl` / `conversion_rate`), 0) AS `total` FROM `' . _DB_PREFIX_ . 'orders` WHERE `valid` = 1 AND `date_add`' . $between,
            false
        );
        $customers = (int) $db->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'customer` WHERE `is_guest` = 0 AND `date_add`' . $between, false);
        $text = new Text($this->module, $idShop);
        $count = (int) ($orders['orders'] ?? 0);

        return new Message(
            'report.daily',
            $idShop,
            $count === 1
                ? $text->trans('Yesterday: 1 paid order')
                : $text->trans('Yesterday: %count% paid orders', ['%count%' => $count]),
            Message::join([
                $text->trans('Sales: %total%', ['%total%' => $text->price((float) ($orders['total'] ?? 0), (int) \Configuration::get('PS_CURRENCY_DEFAULT', null, null, $idShop))]),
                $text->trans('New customers: %count%', ['%count%' => $customers]),
            ]),
            $day
        );
    }

    /** @return array<int, int> shop id => hour */
    private function shops(): array
    {
        $shops = [];
        $connection = new Connection();
        foreach (\Shop::getShops(true, null, true) as $idShop) {
            $settings = new Settings((int) $idShop);
            if ($settings->isOn('report.daily') && $connection->isConnected((int) $idShop)) {
                $shops[(int) $idShop] = $settings->get('summary_hour');
            }
        }

        return $shops;
    }
}
