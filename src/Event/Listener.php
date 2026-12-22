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

use PrestaShop\Module\Pushimo\Settings;

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Turns PrestaShop hooks into notifications. One method per hook. */
final class Listener
{
    /** @var array<int, true> orders created during this request: their first status is part of "New order" */
    private static array $created = [];

    private readonly Notifier $notifier;

    public function __construct(private readonly \Pushimo $module)
    {
        $this->notifier = new Notifier($module);
    }

    /** @param array<string, mixed> $params */
    public function order(array $params): void
    {
        $order = $params['order'] ?? null;
        if (!$order instanceof \Order || !$order->id) {
            return;
        }
        self::$created[(int) $order->id] = true;

        $status = $params['orderStatus'] ?? null;
        if ($status instanceof \OrderState && $this->isErrorStatus((int) $status->id)) {
            $this->paymentError($order);

            return;
        }
        $settings = new Settings((int) $order->id_shop);
        if (!$settings->isOn('order.new')) {
            return;
        }
        $rate = (float) $order->conversion_rate ?: 1.0;
        if ($settings->get('min_total') > 0 && (float) $order->total_paid_tax_incl / $rate < $settings->get('min_total')) {
            return;
        }

        $text = new Text($this->module, (int) $order->id_shop);
        $items = 0;
        foreach (\is_array($order->product_list ?? null) ? $order->product_list : [] as $product) {
            $items += (int) ($product['cart_quantity'] ?? 0);
        }
        $this->notifier->push(new Message(
            'order.new',
            (int) $order->id_shop,
            $text->trans('New order #%id%: %total%', ['%id%' => (int) $order->id, '%total%' => $text->price((float) $order->total_paid_tax_incl, (int) $order->id_currency)]),
            Message::join([
                $this->customerName($settings, (int) $order->id_customer),
                $items > 0 ? ($items === 1 ? $text->trans('1 item') : $text->trans('%count% items', ['%count%' => $items])) : null,
                (string) $order->payment,
                (string) $order->reference,
            ]),
            (string) $order->id
        ));
    }

    /** @param array<string, mixed> $params */
    public function orderStatus(array $params): void
    {
        $idOrder = (int) ($params['id_order'] ?? 0);
        $status = $params['newOrderStatus'] ?? null;
        if ($idOrder < 1 || !$status instanceof \OrderState || isset(self::$created[$idOrder])) {
            return;
        }
        $order = new \Order($idOrder);
        if (!\Validate::isLoadedObject($order)) {
            return;
        }
        if ($this->isErrorStatus((int) $status->id)) {
            $this->paymentError($order);

            return;
        }
        $settings = new Settings((int) $order->id_shop);
        if (!$settings->isOn('order.status') || ($settings->statuses() && !\in_array((int) $status->id, $settings->statuses(), true))) {
            return;
        }
        $text = new Text($this->module, (int) $order->id_shop);
        $name = (string) (new \OrderState((int) $status->id, $text->idLang))->name;
        $this->notifier->push(new Message(
            'order.status',
            (int) $order->id_shop,
            $text->trans('Order #%id%: %status%', ['%id%' => $idOrder, '%status%' => $name]),
            Message::join([
                $this->customerName($settings, (int) $order->id_customer),
                $text->price((float) $order->total_paid_tax_incl, (int) $order->id_currency),
                (string) $order->reference,
            ]),
            $idOrder . ':' . $status->id . ':' . date('Ymd')
        ));
    }

    /** @param array<string, mixed> $params */
    public function refund(array $params): void
    {
        $slip = $params['object'] ?? null;
        if (!$slip instanceof \OrderSlip) {
            return;
        }
        $order = new \Order((int) $slip->id_order);
        if (!\Validate::isLoadedObject($order)) {
            return;
        }
        $amount = (float) $slip->total_products_tax_incl + (float) $slip->total_shipping_tax_incl;
        $text = new Text($this->module, (int) $order->id_shop);
        $this->notifier->push(new Message(
            'order.refund',
            (int) $order->id_shop,
            $text->trans('Refund on order #%id%: %total%', ['%id%' => (int) $order->id, '%total%' => $text->price($amount > 0 ? $amount : (float) $slip->amount, (int) $order->id_currency)]),
            (string) $order->reference,
            (string) $slip->id
        ));
    }

    /** @param array<string, mixed> $params */
    public function orderReturn(array $params): void
    {
        $return = $params['orderReturn'] ?? null;
        if (!$return instanceof \OrderReturn) {
            return;
        }
        $order = new \Order((int) $return->id_order);
        if (!\Validate::isLoadedObject($order)) {
            return;
        }
        $text = new Text($this->module, (int) $order->id_shop);
        $this->notifier->push(new Message(
            'order.return',
            (int) $order->id_shop,
            $text->trans('Return requested for order #%id%', ['%id%' => (int) $order->id]),
            Message::join([$this->customerName(new Settings((int) $order->id_shop), (int) $order->id_customer), (string) $order->reference]),
            (string) $return->id
        ));
    }

    /** @param array<string, mixed> $params */
    public function customer(array $params): void
    {
        $customer = $params['newCustomer'] ?? null;
        if (!$customer instanceof \Customer || $customer->is_guest) {
            return;
        }
        $idShop = (int) $customer->id_shop ?: (int) \Context::getContext()->shop->id;
        $text = new Text($this->module, $idShop);
        $this->notifier->push(new Message(
            'customer.new',
            $idShop,
            $text->trans('New customer account'),
            (new Settings($idShop))->get('customer_details') ? $customer->firstname . ' ' . $customer->lastname : $text->trans('A customer created an account in your shop.'),
            (string) $customer->id
        ));
    }

    /** @param array<string, mixed> $params */
    public function customerMessage(array $params): void
    {
        $message = $params['object'] ?? null;
        if (!$message instanceof \CustomerMessage || (int) $message->id_employee > 0 || $message->private) {
            return;
        }
        $thread = new \CustomerThread((int) $message->id_customer_thread);
        if (!\Validate::isLoadedObject($thread)) {
            return;
        }
        $idShop = (int) $thread->id_shop;
        $settings = new Settings($idShop);
        if (!$settings->isOn('customer.message')) {
            return;
        }
        $idOrder = (int) $thread->id_order;
        if ($idOrder > 0 && (int) (new \Order($idOrder))->current_state === 0) {
            return; // Note left at checkout: the order is being created right now.
        }
        $text = new Text($this->module, $idShop);
        $this->notifier->push(new Message(
            'customer.message',
            $idShop,
            $idOrder > 0 ? $text->trans('New message about order #%id%', ['%id%' => $idOrder]) : $text->trans('New customer message'),
            $settings->get('customer_details') ? Message::line((string) $message->message, 200) : $text->trans('Open Customer service in your back office to read it.'),
            (string) $message->id
        ));
    }

    /** @param array<string, mixed> $params */
    public function newsletter(array $params): void
    {
        $email = (string) ($params['email'] ?? '');
        if ((string) ($params['action'] ?? '') !== '0' || !empty($params['error']) || $email === '') {
            return;
        }
        $idShop = (int) \Context::getContext()->shop->id;
        $text = new Text($this->module, $idShop);
        $this->notifier->push(new Message(
            'customer.newsletter',
            $idShop,
            $text->trans('New newsletter subscriber'),
            (new Settings($idShop))->get('customer_details') ? $email : '',
            hash('sha256', mb_strtolower($email))
        ));
    }

    /** @param array<string, mixed> $params */
    public function stock(array $params): void
    {
        $idProduct = (int) ($params['id_product'] ?? 0);
        $idCombination = (int) ($params['id_product_attribute'] ?? 0);
        $now = (int) ($params['quantity'] ?? 0);
        $change = isset($params['delta_quantity']) ? (int) $params['delta_quantity'] : null;
        if ($idProduct < 1 || ($change !== null && $change >= 0)) {
            return; // Restocked or unchanged.
        }
        $before = $change === null ? null : $now - $change;
        $idShop = (int) ($params['id_shop'] ?? 0) ?: (int) \Context::getContext()->shop->id;
        $settings = new Settings($idShop);

        $event = null;
        if ($now <= 0) {
            if ($settings->isOn('stock.out') && ($before === null || $before > 0)) {
                $event = 'stock.out';
            }
        } elseif ($settings->isOn('stock.low')) {
            $event = 'stock.low';
        }
        if ($event === null || !\Configuration::get('PS_STOCK_MANAGEMENT')) {
            return;
        }

        $text = new Text($this->module, $idShop);
        $product = $this->product($idProduct, $idCombination, $idShop, $text->idLang);
        if ($product === null) {
            return;
        }
        if ($event === 'stock.low') {
            $limit = $product['threshold'] ?? $settings->get('low_stock');
            if ($now > $limit || ($before !== null && $before <= $limit)) {
                return;
            }
        }
        $this->notifier->push(new Message(
            $event,
            $idShop,
            $event === 'stock.out'
                ? $text->trans('Out of stock: %product%', ['%product%' => $product['name']])
                : $text->trans('Low stock: %product%', ['%product%' => $product['name']]),
            Message::join([
                $event === 'stock.low' ? $text->trans('%count% left', ['%count%' => $now]) : null,
                $product['reference'],
            ]),
            $idProduct . ':' . $idCombination . ':' . date('Ymd')
        ));
    }

    private function paymentError(\Order $order): void
    {
        $text = new Text($this->module, (int) $order->id_shop);
        $this->notifier->push(new Message(
            'order.payment_error',
            (int) $order->id_shop,
            $text->trans('Payment problem on order #%id%', ['%id%' => (int) $order->id]),
            Message::join([
                $text->price((float) $order->total_paid_tax_incl, (int) $order->id_currency),
                (string) $order->payment,
                (string) $order->reference,
            ]),
            (string) $order->id
        ));
    }

    private function isErrorStatus(int $idStatus): bool
    {
        return $idStatus === (int) \Configuration::get('PS_OS_ERROR');
    }

    private function customerName(Settings $settings, int $idCustomer): ?string
    {
        if (!$settings->get('customer_details')) {
            return null;
        }
        $customer = new \Customer($idCustomer);

        return \Validate::isLoadedObject($customer) ? $customer->firstname . ' ' . $customer->lastname : null;
    }

    /**
     * Name, reference and the product's own low stock level, in one query.
     *
     * @return array{name: string, reference: string, threshold: int|null}|null
     */
    private function product(int $idProduct, int $idCombination, int $idShop, int $idLang): ?array
    {
        $query = new \DbQuery();
        $query->select('p.reference, pl.name, ps.low_stock_threshold, ps.active, ps.cache_default_attribute');
        $query->from('product', 'p');
        $query->innerJoin('product_shop', 'ps', 'ps.id_product = p.id_product AND ps.id_shop = ' . $idShop);
        $query->innerJoin('product_lang', 'pl', 'pl.id_product = p.id_product AND pl.id_shop = ' . $idShop . ' AND pl.id_lang = ' . $idLang);
        $query->where('p.id_product = ' . $idProduct);
        $row = \Db::getInstance()->getRow($query, false);
        if (!$row || !$row['active'] || ($idCombination === 0 && (int) $row['cache_default_attribute'] > 0)) {
            return null; // Hidden product, or the total of a product that has combinations.
        }
        $threshold = $row['low_stock_threshold'];
        $name = (string) $row['name'];
        if ($idCombination > 0) {
            $combination = new \Combination($idCombination, null, $idShop);
            $threshold = $combination->low_stock_threshold ?: $threshold;
            $row['reference'] = $combination->reference ?: $row['reference'];
            $name = (string) \Product::getProductName($idProduct, $idCombination, $idLang);
        }

        return ['name' => Message::line($name, 150), 'reference' => (string) $row['reference'], 'threshold' => (int) $threshold > 0 ? (int) $threshold : null];
    }
}
