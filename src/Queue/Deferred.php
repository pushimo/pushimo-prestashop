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
use PrestaShop\Module\Pushimo\Event\Notifier;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Sends the queue after the page was delivered to the visitor.
 *
 * PHP-FPM and LiteSpeed can close the connection first and keep working. Other
 * servers call the module's own background address. No cron job is required.
 */
final class Deferred
{
    private static bool $scheduled = false;

    public static function schedule(\Pushimo $module): void
    {
        if (self::$scheduled) {
            return;
        }
        self::$scheduled = true;
        register_shutdown_function(static function () use ($module): void {
            try {
                self::run($module);
            } catch (\Throwable $e) {
                \PrestaShopLogger::addLog('Pushimo: ' . $e->getMessage(), 2, null, 'Module', (int) $module->id, true);
            }
        });
    }

    /** Makes sure a run happens at this time or earlier. */
    public static function remindAt(int $time): void
    {
        $next = (int) \Configuration::getGlobalValue(Config::NEXT_RUN);
        if ($next === 0 || $time < $next) {
            \Configuration::updateGlobalValue(Config::NEXT_RUN, $time);
        }
    }

    private static function run(\Pushimo $module): void
    {
        (new Notifier($module))->flush();
        $sender = new Sender($module);

        if (\PHP_SAPI === 'cli') {
            $sender->run();

            return;
        }
        ignore_user_abort(true);
        foreach (['fastcgi_finish_request', 'litespeed_finish_request'] as $finish) {
            if (\function_exists($finish)) {
                if (session_status() === \PHP_SESSION_ACTIVE) {
                    session_write_close();
                }
                $finish();
                $sender->run();

                return;
            }
        }
        if (!self::callWorker()) {
            // The server cannot call itself: send here, with little time so the page is not held.
            $sender->run(3);
        }
    }

    /** Starts the queue in another process and does not wait for it. */
    private static function callWorker(): bool
    {
        $curl = curl_init(\Context::getContext()->link->getModuleLink('pushimo', 'cron', [], true));
        if ($curl === false) {
            return false;
        }
        curl_setopt_array($curl, [
            \CURLOPT_POST => true,
            \CURLOPT_POSTFIELDS => http_build_query(['token' => (string) \Configuration::getGlobalValue(Config::TOKEN)]),
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_CONNECTTIMEOUT_MS => 500,
            \CURLOPT_TIMEOUT_MS => 1000,
            \CURLOPT_NOSIGNAL => true,
        ]);
        curl_exec($curl);

        // A timeout after connecting is the normal case: the worker received the request and is busy sending.
        return (int) curl_getinfo($curl, \CURLINFO_RESPONSE_CODE) === 200
            || (curl_errno($curl) === \CURLE_OPERATION_TIMEDOUT && curl_getinfo($curl, \CURLINFO_CONNECT_TIME) > 0);
    }
}
