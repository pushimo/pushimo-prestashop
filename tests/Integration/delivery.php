<?php

/**
 * Checks the queue against a fake API that answers with errors on demand.
 *
 * Usage, on a test shop only: php delivery.php /path/to/prestashop http://127.0.0.1:8095 /path/to/mode-file
 */

declare(strict_types=1);

use PrestaShop\Module\Pushimo\Config;
use PrestaShop\Module\Pushimo\Connection;
use PrestaShop\Module\Pushimo\DailySummary;
use PrestaShop\Module\Pushimo\Event\Message;
use PrestaShop\Module\Pushimo\Event\Notifier;
use PrestaShop\Module\Pushimo\Queue\Repository;
use PrestaShop\Module\Pushimo\Queue\Sender;
use PrestaShop\Module\Pushimo\Settings;

if (\PHP_SAPI !== 'cli') {
    exit;
}
define('_PUSHIMO_API_URL_', $argv[2]);
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
require rtrim($argv[1], '/') . '/config/config.inc.php';
Shop::setContext(Shop::CONTEXT_ALL);

$mode = static fn (string $m) => file_put_contents($argv[3], $m);
$calls = static fn (): int => count(file(dirname($argv[3]) . '/log') ?: []);
$fail = 0;
$check = static function (string $name, bool $ok) use (&$fail): void {
    $fail += $ok ? 0 : 1;
    echo $ok ? '  ok   ' : '  FAIL ', $name, "\n";
};
$module = Module::getInstanceByName('pushimo');
$connection = new Connection();
$table = _DB_PREFIX_ . 'pushimo_notification';
$db = Db::getInstance();
$last = static fn (): array => $db->executeS("SELECT * FROM `$table` ORDER BY id_notification DESC LIMIT 1", true, false)[0];
$due = static fn () => $db->execute("UPDATE `$table` SET next_attempt = 1 WHERE status = 'queued'");
$push = static function (string $event = 'order.new') use ($module): void {
    (new Notifier($module))->push(new Message($event, 1, 'Test ' . $event, 'Text', bin2hex(random_bytes(6))));
};
$run = static fn (): array => (new Sender($module))->run();
$db->execute("DELETE FROM `$table`");
$key = $connection->key(1);
(new Settings())->setEvent('order.new', true);
$connection->noteSuccess($key, null);

$mode('ok');
$push();
$run();
$check('sent, text removed from the database', $last()['status'] === 'sent' && $last()['payload'] === null && (int) $last()['devices'] === 1);
(new Notifier($module))->push(new Message('order.new', 1, 'A', 'b', 'same'));
(new Notifier($module))->push(new Message('order.new', 1, 'A', 'b', 'same'));
$check('the same event is stored once', (int) $db->getValue("SELECT COUNT(*) FROM `$table`", false) === 2);
$run();

$mode('500');
$push();
$run();
$row = $last();
$check('server error: waits and tries again', $row['status'] === 'queued' && (int) $row['attempts'] === 1 && $row['next_attempt'] > time() + 50);
$before = $calls();
$run();
$check('no call before its time', $calls() === $before);
for ($i = 0; $i < 6; ++$i) {
    $due();
    $run();
}
$check('gives up after 6 attempts', $last()['status'] === 'failed' && $calls() === $before + 5);
$mode('ok');
Repository::requeue(1, (int) $last()['id_notification']);
$run();
$check('"Send again" works', $last()['status'] === 'sent');

$mode('429');
$push();
$push();
$before = $calls();
$run();
$row = $last();
$check('busy: one call only, whole queue waits', $calls() === $before + 1 && $row['status'] === 'queued' && (int) $row['attempts'] === 0 && abs($row['next_attempt'] - time() - 30) < 4);
$mode('ok');
$due();
$check('then everything leaves', $run()['sent'] === 2);

$mode('422');
$push();
$run();
$check('refused by the API: failed, not repeated', $last()['status'] === 'failed');

$mode('401');
$push();
$run();
$check('key refused: paused, alert kept', $connection->pause(1) === 'auth' && $last()['status'] === 'queued');
$mode('ok');
$due();
$run();
$check('works again: pause ends by itself', $connection->pause(1) === null && $last()['status'] === 'sent');

$mode('402');
$push();
$run();
$check('limit reached: paused', $connection->pause(1) === 'quota' && $last()['status'] === 'blocked');
$before = $calls();
$push();
$run();
$check('limit reached: no more calls', $calls() === $before && $last()['status'] === 'blocked');
$connection->noteSuccess($key, null);

$mode('ok');
for ($i = 0; $i < 30; ++$i) {
    $push('order.status');
}
$before = $calls();
$run();
$check('30 status changes at once: 5 + 1 summary', $calls() === $before + 6 && str_contains($last()['title'], '25'));
for ($i = 0; $i < 30; ++$i) {
    $push();
}
$check('orders are never grouped', $run()['sent'] === 30);

$hour = (int) date('G');
(new Settings())->save(['quiet' => true, 'quiet_from' => $hour, 'quiet_to' => ($hour + 2) % 24]);
$push('order.status');
$row = $last();
$check('quiet hours: waits', $row['status'] === 'queued' && $row['next_attempt'] > time() + 3000 && (int) Configuration::getGlobalValue(Config::NEXT_RUN) > 0);
$push();
$run();
$check('quiet hours: high priority leaves now', $last()['status'] === 'sent');
(new Settings())->save(['quiet' => false]);

(new Settings())->setEvent('report.daily', true);
(new Settings())->save(['summary_hour' => 0]);
Configuration::updateGlobalValue(Config::SUMMARY_DAY, '');
$summary = new DailySummary($module);
$summary->queueDue();
$first = $last();
$check('daily summary: ' . $first['title'], $first['event'] === 'report.daily');
$total = (int) $db->getValue("SELECT COUNT(*) FROM `$table`", false);
$summary->queueDue();
$run();
$check('daily summary: once a day, next one planned', (int) $db->getValue("SELECT COUNT(*) FROM `$table`", false) === $total && (int) Configuration::getGlobalValue(Config::NEXT_RUN) > time());
(new Settings())->setEvent('report.daily', false);

(new Settings())->setEvent('order.new', false);
$push();
$check('switched off: nothing stored', (int) $db->getValue("SELECT COUNT(*) FROM `$table`", false) === $total);
(new Settings())->setEvent('order.new', true);

$stored = (string) Configuration::get(Config::API_KEY);
$check('key is encrypted in the database', $stored !== '' && !str_contains($stored, 'pak_live_'));
$accounts = (string) Configuration::getGlobalValue(Config::ACCOUNTS);
$check('key is not in the account cache', !str_contains($accounts, 'pak_live_'));

$db->execute("INSERT INTO `$table` (id_shop, event, title, unique_key, status, created_at) SELECT 1, 'test', 'x', SHA1(CONCAT(RAND(), a.id_configuration, UUID())), 'sent', 1 FROM " . _DB_PREFIX_ . 'configuration a, ' . _DB_PREFIX_ . 'lang_shop, ' . _DB_PREFIX_ . 'configuration c LIMIT 600');
Repository::trim();
$check('history keeps the last 500', (int) $db->getValue("SELECT COUNT(*) FROM `$table`", false) <= 500 + (int) $db->getValue("SELECT COUNT(*) FROM `$table` WHERE status = 'queued'", false));

echo $fail, " failed\n";
