<?php

/**
 * Fires every event in a real PrestaShop and prints what the module queued.
 *
 * Usage, on a test shop only: php events.php /path/to/prestashop
 */

declare(strict_types=1);

if (\PHP_SAPI !== 'cli') {
    exit;
}
$root = rtrim($argv[1] ?? '', '/');
$_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
error_reporting(\E_ALL & ~\E_DEPRECATED & ~\E_USER_DEPRECATED);
$bad = [];
set_error_handler(static function (int $no, string $text, string $file, int $line) use (&$bad): bool {
    if (str_contains($file, '/modules/pushimo/')) {
        $bad[] = "$text in $file:$line";
    }

    return false;
});
require $root . '/config/config.inc.php';
global $kernel;
if (!$kernel) {
    require_once $root . '/app/AppKernel.php';
    if (is_file($root . '/app/FrontKernel.php')) {
        require_once $root . '/app/FrontKernel.php';
    }
    $class = class_exists('FrontKernel') ? 'FrontKernel' : 'AppKernel';
    $kernel = new $class('prod', false);
    $kernel->boot();
}

$context = Context::getContext();
$context->shop = new Shop(1);
Shop::setContext(Shop::CONTEXT_SHOP, 1);
$context->language = new Language((int) Configuration::get('PS_LANG_DEFAULT'));
$context->currency = new Currency((int) Configuration::get('PS_CURRENCY_DEFAULT'));
$context->employee = new Employee(1);
$context->country = new Country((int) Configuration::get('PS_COUNTRY_DEFAULT'));
Configuration::set('PS_MAIL_METHOD', 3);

$table = _DB_PREFIX_ . 'pushimo_notification';
$db = Db::getInstance();
$last = (int) $db->getValue("SELECT MAX(id_notification) FROM `$table`", false);
$fail = 0;
$check = static function (string $name, string $event, int $count = 1) use ($db, $table, &$last, &$fail): void {
    $rows = $db->executeS("SELECT * FROM `$table` WHERE id_notification > $last ORDER BY id_notification", true, false);
    $match = array_filter($rows, static fn (array $r): bool => $r['event'] === $event);
    $ok = count($match) === $count && count($rows) === $count;
    $fail += $ok ? 0 : 1;
    echo $ok ? '  ok   ' : '  FAIL ', $name, "\n";
    foreach ($rows as $row) {
        $payload = json_decode((string) $row['payload'], true);
        echo '         ', $row['event'], ' | ', $row['title'], ' | ', $payload['message'] ?? '', "\n";
        $last = (int) $row['id_notification'];
    }
};

// A customer
$customer = new Customer();
$customer->firstname = 'Marie';
$customer->lastname = 'Durand';
$customer->email = 'marie' . time() . '@example.com';
$customer->passwd = (new PrestaShop\PrestaShop\Core\Crypto\Hashing())->hash('Test_pass_99');
$customer->add();
Hook::exec('actionCustomerAccountAdd', ['newCustomer' => $customer]);
$check('new customer', 'customer.new');

// An order
$address = new Address();
$address->id_customer = (int) $customer->id;
$address->firstname = 'Marie';
$address->lastname = 'Durand';
$address->address1 = '1 rue de Paris';
$address->city = 'Paris';
$address->postcode = '75001';
$address->id_country = (int) $context->country->id;
$address->id_state = $context->country->contains_states ? (int) State::getStatesByIdCountry((int) $context->country->id)[0]['id_state'] : 0;
$address->phone = '0102030405';
$address->alias = 'Home';
$address->add();

$product = (int) $db->getValue('SELECT id_product FROM ' . _DB_PREFIX_ . 'product WHERE product_type IN ("standard","") AND active = 1 AND id_product NOT IN (SELECT id_product FROM ' . _DB_PREFIX_ . 'product_attribute) ORDER BY id_product', false);
StockAvailable::setQuantity($product, 0, 40);
$check('restock says nothing', 'stock.low', 0);
$payment = Module::getInstanceByName('ps_wirepayment');
$order = static function (int $quantity, int $state) use ($context, $customer, $address, $product, $payment): Order {
    $context->customer = $customer;
    $cart = new Cart();
    $cart->id_customer = (int) $customer->id;
    $cart->id_address_delivery = $cart->id_address_invoice = (int) $address->id;
    $cart->id_lang = (int) $context->language->id;
    $cart->id_currency = (int) $context->currency->id;
    $cart->id_shop = 1;
    $cart->id_carrier = (int) Configuration::get('PS_CARRIER_DEFAULT');
    $cart->secure_key = $customer->secure_key;
    $cart->add();
    $context->cart = $cart;
    $cart->updateQty($quantity, $product);
    $payment->validateOrder((int) $cart->id, $state, $cart->getOrderTotal(), 'Bank wire', null, [], null, false, $customer->secure_key);

    return new Order((int) $payment->currentOrder);
};
$o = $order(2, (int) Configuration::get('PS_OS_BANKWIRE'));
$check('new order, one notification only', 'order.new');
// The next status arrives in another request.
(new ReflectionProperty(PrestaShop\Module\Pushimo\Event\Listener::class, 'created'))->setValue(null, []);
$o->setCurrentState((int) Configuration::get('PS_OS_PAYMENT'));
$check('status: paid', 'order.status');
$o->setCurrentState((int) Configuration::get('PS_OS_PREPARATION'));
$check('status not chosen: silent', 'order.status', 0);
Hook::exec('actionOrderStatusPostUpdate', ['newOrderStatus' => new OrderState((int) Configuration::get('PS_OS_PAYMENT'), (int) $context->language->id), 'id_order' => (int) $o->id]);
$check('same status fired twice: silent', 'order.status', 0);

$details = $o->getOrderDetailList();
$slip = new OrderSlip();
$slip->id_customer = (int) $customer->id;
$slip->id_order = (int) $o->id;
$slip->amount = $slip->total_products_tax_incl = $slip->total_products_tax_excl = 5.0;
$slip->total_shipping_tax_incl = $slip->total_shipping_tax_excl = 0.0;
$slip->conversion_rate = 1.0;
$slip->shipping_cost = false;
$slip->partial = 1;
$slip->add();
$check('refund', 'order.refund');

$return = new OrderReturn();
$return->id_customer = (int) $customer->id;
$return->id_order = (int) $o->id;
$return->question = 'Too small';
$return->state = 1;
$return->add();
Hook::exec('actionOrderReturn', ['orderReturn' => $return]);
$check('return request', 'order.return');

$o2 = $order(1, (int) Configuration::get('PS_OS_ERROR'));
$check('order with failed payment', 'order.payment_error');

$thread = new CustomerThread();
$thread->id_contact = 1;
$thread->id_shop = 1;
$thread->id_lang = (int) $context->language->id;
$thread->id_customer = (int) $customer->id;
$thread->email = $customer->email;
$thread->status = 'open';
$thread->token = Tools::passwdGen(12);
$thread->add();
$message = new CustomerMessage();
$message->id_customer_thread = (int) $thread->id;
$message->message = 'Hello, when will <b>my order</b> arrive?';
$message->add();
$check('customer message', 'customer.message');
$reply = new CustomerMessage();
$reply->id_customer_thread = (int) $thread->id;
$reply->id_employee = 1;
$reply->message = 'Tomorrow!';
$reply->add();
$check('your own reply: silent', 'customer.message', 0);

(new PrestaShop\Module\Pushimo\Settings())->setEvent('customer.newsletter', true);
Hook::exec('actionNewsletterRegistrationAfter', ['email' => $customer->email, 'action' => '0', 'error' => '']);
$check('newsletter', 'customer.newsletter');

StockAvailable::updateQuantity($product, 0, 6 - StockAvailable::getQuantityAvailableByProduct($product, 0));
$check('above the limit: silent', 'stock.low', 0);
StockAvailable::updateQuantity($product, 0, -2);
$check('low stock', 'stock.low');
StockAvailable::updateQuantity($product, 0, -1);
$check('still low: silent', 'stock.low', 0);
StockAvailable::updateQuantity($product, 0, -3);
$check('out of stock', 'stock.out');

echo $bad ? "PHP notices from the module:\n" . implode("\n", array_unique($bad)) . "\n" : "No PHP notice from the module.\n";
echo $fail, " failed\n";
