<?php
/**
 * Pushimo for PrestaShop
 *
 * @author    Pushimo <support@pushimo.com>
 * @copyright 2026 Pushimo
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

use PrestaShop\Module\Pushimo\Config;
use PrestaShop\Module\Pushimo\Queue\Sender;

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Background worker: sends waiting notifications. Protected by a secret token. */
class PushimoCronModuleFrontController extends ModuleFrontController
{
    public function init()
    {
        // No page is shown, so the theme, cart and customer are not loaded.
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex');
        header('Content-Type: application/json');
        $token = (string) Configuration::getGlobalValue(Config::TOKEN);
        if ($token === '' || !hash_equals($token, (string) Tools::getValue('token'))) {
            http_response_code(403);
            exit(json_encode(['error' => 'invalid_token']));
        }
        ignore_user_abort(true);
        exit(json_encode((new Sender($this->module))->run()));
    }
}
