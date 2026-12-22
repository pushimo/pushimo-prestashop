<?php
/**
 * Pushimo for PrestaShop
 *
 * @author    Pushimo <support@pushimo.com>
 * @copyright 2026 Pushimo
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

use PrestaShop\Module\Pushimo\Admin\View;
use PrestaShop\Module\Pushimo\Config;
use PrestaShop\Module\Pushimo\Connection;
use PrestaShop\Module\Pushimo\ConnectionError;
use PrestaShop\Module\Pushimo\Event\Catalog;
use PrestaShop\Module\Pushimo\Queue\Deferred;
use PrestaShop\Module\Pushimo\Queue\Repository;
use PrestaShop\Module\Pushimo\Settings;
use Pushimo\Exception\PushimoException;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The Pushimo screen. PrestaShop checks the employee, the security token and the
 * "view" right before any method here runs; every change also needs the "edit" right.
 */
class AdminPushimoController extends ModuleAdminController
{
    /** @var Pushimo */
    public $module;

    /** @var View */
    private $view;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->display = 'view';
        parent::__construct();
        if (!$this->module->isReady()) {
            Tools::redirectAdmin($this->context->link->getAdminLink('AdminModules'));
        }
        $this->view = new View($this->module);
        $this->meta_title = ['Pushimo'];
    }

    public function initPageHeaderToolbar()
    {
        $this->page_header_toolbar_title = 'Pushimo';
        if ((new Connection())->isConnected()) {
            $this->page_header_toolbar_btn['pushimo_dashboard'] = [
                'href' => Config::link('dashboard'),
                'desc' => $this->view->t('Pushimo dashboard'),
                'icon' => 'icon-external-link',
                'target' => true,
            ];
        }
        parent::initPageHeaderToolbar();
        // A single screen: PrestaShop's default "back to list" button leads nowhere.
        unset($this->page_header_toolbar_btn['back'], $this->toolbar_btn['back']);
    }

    public function setMedia($isNewTheme = false)
    {
        parent::setMedia($isNewTheme);
        $this->addCSS($this->module->getPathUri() . 'views/css/admin.css?v=' . $this->module->version, 'all', null, false);
        $this->addJS($this->module->getPathUri() . 'views/js/admin.js?v=' . $this->module->version, false);
    }

    public function initContent()
    {
        if (!$this->ajax) {
            $result = (string) Tools::getValue('pushimo_result');
            $this->context->smarty->assign(['pushimo' => $this->view->page() + [
                'ajax_url' => $this->context->link->getAdminLink('AdminPushimo'),
                'can_edit' => $this->canEdit(),
                'result' => $result,
                'result_text' => $result === '' || $result === 'connected' ? '' : $this->view->error($result),
                'tpl' => _PS_MODULE_DIR_ . 'pushimo/views/templates/admin/',
            ]]);
            $this->content = $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'pushimo/views/templates/admin/page.tpl');
        }
        parent::initContent();
    }

    public function renderView()
    {
        return '';
    }

    /** Sends the owner to pushimo.com to approve this shop. */
    public function displayAjaxStart()
    {
        $this->requireEdit();
        $this->reply(['redirect' => (new Connection())->startUrl($this->context->link->getAdminLink('AdminPushimo'))]);
    }

    public function displayAjaxConnect()
    {
        $this->requireEdit();
        try {
            (new Connection())->connectWithKey((string) Tools::getValue('key'));
        } catch (ConnectionError $e) {
            $this->fail($this->view->error($e->reason === 'auth' || $e->reason === 'invalid_api_key' ? 'invalid_key' : $e->reason));
        }
        $this->reply(['reload' => true]);
    }

    public function displayAjaxDisconnect()
    {
        $this->requireEdit();
        try {
            (new Connection())->disconnect();
        } catch (ConnectionError $e) {
            $this->fail($this->view->error($e->reason));
        }
        $this->reply(['reload' => true]);
    }

    public function displayAjaxTest()
    {
        $this->requireEdit();
        $connection = new Connection();
        $key = $connection->key();
        if ($key === null) {
            $this->fail($this->view->error('unreadable'));
        }
        $settings = new Settings();
        $title = $this->view->t('Test from %shop%', ['%shop%' => $settings->source()]);
        $payload = [
            'source' => $settings->source(),
            'title' => mb_substr($title, 0, 250),
            'message' => $this->view->t('Your shop is connected. New orders will appear here.'),
            'priority' => 'high',
            'metadata' => ['event' => 'test', 'platform' => 'prestashop'],
        ];
        if ($settings->get('devices')) {
            $payload['devices'] = $settings->get('devices');
        }
        $idShop = (int) $this->context->shop->id;
        try {
            $sent = $connection->client($key)->send($payload);
        } catch (PushimoException $e) {
            $connection->noteError($key, $e);
            Repository::add($idShop, 'test', $title, [], bin2hex(random_bytes(20)), 'failed', 0, $e->errorCode);
            $this->fail($this->view->error($e->errorCode), $this->partials());
        }
        $connection->noteSuccess($key, $sent->quota);
        if ($sent->devices > 0 && empty($connection->account()['devices'])) {
            $this->refreshQuietly($connection, $key);
        }
        Repository::add($idShop, 'test', $title, [], bin2hex(random_bytes(20)), 'sent', 0, '', $sent->devices);
        $this->reply([
            'ok' => $sent->devices !== 0,
            'message' => $sent->devices === 0
                ? $this->view->t('Pushimo works, but no phone is linked yet. Install the Pushimo app and enter your User Key in it.')
                : $this->view->t('Test sent. It should be on your phone now.'),
        ] + $this->partials());
    }

    public function displayAjaxRefresh()
    {
        $connection = new Connection();
        $key = $connection->key();
        if ($key !== null) {
            try {
                $connection->refresh($key);
            } catch (PushimoException $e) {
                $this->fail($this->view->error($e->errorCode), $this->partials());
            }
        }
        $this->reply($this->partials());
    }

    public function displayAjaxEvent()
    {
        $this->requireEdit();
        $event = (string) Tools::getValue('event');
        if (!isset(Catalog::EVENTS[$event])) {
            $this->fail($this->view->t('Unknown notification.'));
        }
        (new Settings())->setEvent($event, (bool) Tools::getValue('on'));
        $this->planSummary();
        $this->reply(['message' => $this->view->t('Saved')]);
    }

    public function displayAjaxOptions()
    {
        $this->requireEdit();
        $values = [];
        foreach (Settings::defaults() as $name => $default) {
            $values[$name] = Tools::getValue($name, is_array($default) || $name === 'statuses' ? [] : false);
        }
        $values['min_total'] = str_replace(',', '.', (string) $values['min_total']);
        (new Settings())->save($values);
        $this->planSummary();
        $this->reply(['message' => $this->view->t('Saved')]);
    }

    public function displayAjaxHistory()
    {
        $this->reply(['history' => $this->historyHtml(Tools::getValue('status') === 'problem' ? 'problem' : 'all', (int) Tools::getValue('page'))]);
    }

    public function displayAjaxRetry()
    {
        $this->requireEdit();
        foreach (Shop::getContextListShopID() as $idShop) {
            Repository::requeue((int) $idShop, (int) Tools::getValue('id'));
        }
        Deferred::remindAt(time());
        Deferred::schedule($this->module);
        $this->reply(['message' => $this->view->t('Sending again.'), 'history' => $this->historyHtml('all', 1)]);
    }

    public function displayAjaxClear()
    {
        $this->requireEdit();
        Repository::clear(Shop::getContextListShopID());
        $this->reply(['message' => $this->view->t('History cleared.')] + $this->partials());
    }

    /** The background run works out when the next summary is due. */
    private function planSummary()
    {
        if ((new Settings())->isOn('report.daily')) {
            Deferred::remindAt(time());
        }
    }

    private function refreshQuietly(Connection $connection, $key)
    {
        try {
            $connection->refresh($key);
        } catch (PushimoException $e) {
            // The test itself was accepted; the numbers are updated on the next visit.
        }
    }

    private function partials()
    {
        $this->context->smarty->assign('pushimo', $this->view->page() + ['can_edit' => $this->canEdit()]);
        $dir = _PS_MODULE_DIR_ . 'pushimo/views/templates/admin/';

        return [
            'status' => $this->context->smarty->fetch($dir . '_status.tpl'),
            'badge' => $this->context->smarty->fetch($dir . '_badge.tpl'),
            'recent' => $this->context->smarty->fetch($dir . '_recent.tpl'),
            'history' => $this->context->smarty->fetch($dir . '_history.tpl'),
        ];
    }

    private function historyHtml($status, $page)
    {
        $this->context->smarty->assign('pushimo', ['history' => $this->view->history($status, $page), 'can_edit' => $this->canEdit()]);

        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'pushimo/views/templates/admin/_history.tpl');
    }

    private function canEdit()
    {
        return (bool) $this->access('edit') && !(defined('_PS_MODE_DEMO_') && _PS_MODE_DEMO_);
    }

    private function requireEdit()
    {
        if (!$this->canEdit()) {
            $this->fail($this->view->t('You do not have permission to change these settings.'));
        }
    }

    /** @return never */
    private function fail($message, array $more = [])
    {
        $this->reply(['ok' => false, 'message' => $message] + $more);
    }

    /** @return never */
    private function reply(array $data)
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        exit(json_encode($data + ['ok' => true]));
    }
}
