<?php
/**
 * Pushimo for PrestaShop
 *
 * @author    Pushimo <support@pushimo.com>
 * @copyright 2026 Pushimo
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

use PrestaShop\Module\Pushimo\Connection;
use PrestaShop\Module\Pushimo\ConnectionError;

if (!defined('_PS_VERSION_')) {
    exit;
}

/** pushimo.com sends the store owner back here after "Connect to Pushimo". */
class PushimoConnectModuleFrontController extends ModuleFrontController
{
    public function init()
    {
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex');
        header('Referrer-Policy: no-referrer');
        $connection = new Connection();
        $request = $connection->takeState((string) Tools::getValue('state'));
        if ($request === null) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            exit($this->module->translate('This link has expired. Open the Pushimo module in your back office and connect again.'));
        }
        if ($request['shop'] > 0) {
            Shop::setContext(Shop::CONTEXT_SHOP, $request['shop']);
        } elseif ($request['group'] > 0) {
            Shop::setContext(Shop::CONTEXT_GROUP, $request['group']);
        } else {
            Shop::setContext(Shop::CONTEXT_ALL);
        }

        $result = 'connected';
        if (Tools::getValue('error')) {
            $result = 'access_denied';
        } else {
            try {
                $connection->connectWithCode((string) Tools::getValue('code'));
            } catch (ConnectionError $e) {
                $result = $e->reason;
            }
        }
        Tools::redirect($request['back'] . '&pushimo_result=' . rawurlencode($result));
    }
}
