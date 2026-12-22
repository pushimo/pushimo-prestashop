<?php
/**
 * Pushimo for PrestaShop
 *
 * This file stays readable by PHP 7.2 so that an old server shows a clear
 * message instead of an error page. Everything else needs PHP 8.1.
 *
 * @author    Pushimo <support@pushimo.com>
 * @copyright 2026 Pushimo
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

if (PHP_VERSION_ID >= 80100 && file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

class Pushimo extends Module
{
    /** Hooks used by the module. All of them are server side: nothing is added to the shop's pages. */
    const HOOKS = [
        'actionValidateOrder',
        'actionOrderStatusPostUpdate',
        'actionObjectOrderSlipAddAfter',
        'actionOrderReturn',
        'actionCustomerAccountAdd',
        'actionObjectCustomerMessageAddAfter',
        'actionNewsletterRegistrationAfter',
        'actionUpdateQuantity',
        'actionFrontControllerInitAfter',
    ];

    public function __construct()
    {
        $this->name = 'pushimo';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Pushimo';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->trans('Pushimo: Push Notifications', [], 'Modules.Pushimo.Admin');
        $this->description = $this->trans('Get a push notification on your phone for new orders, payments, customers and low stock.', [], 'Modules.Pushimo.Admin');
        $this->confirmUninstall = $this->trans('Uninstall Pushimo? Your settings and the notification history of this shop will be deleted.', [], 'Modules.Pushimo.Admin');
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function install()
    {
        if (!$this->isReady()) {
            $this->_errors[] = PHP_VERSION_ID < 80100
                ? $this->trans('Pushimo needs PHP 8.1 or newer. This server runs PHP %version%.', ['%version%' => PHP_VERSION], 'Modules.Pushimo.Admin')
                : $this->trans('Some files of the module are missing. Please download pushimo.zip again from its releases page.', [], 'Modules.Pushimo.Admin');

            return false;
        }

        return parent::install()
            && (new PrestaShop\Module\Pushimo\Installer($this))->install()
            && $this->registerHook(self::HOOKS);
    }

    public function uninstall()
    {
        if ($this->isReady()) {
            (new PrestaShop\Module\Pushimo\Installer($this))->uninstall();
        }

        return parent::uninstall();
    }

    /** The "Configure" button opens the Pushimo screen. */
    public function getContent()
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminPushimo'));
    }

    /** False when PHP is too old or the vendor folder is missing: the module then does nothing. */
    public function isReady()
    {
        return PHP_VERSION_ID >= 80100 && class_exists('PrestaShop\Module\Pushimo\Installer');
    }

    /** Lets the module's own classes use the protected Module::trans(). */
    public function translate($id, array $parameters = [], $domain = 'Modules.Pushimo.Admin', $locale = null)
    {
        return $this->trans($id, $parameters, $domain, $locale);
    }

    public function hookActionValidateOrder($params)
    {
        $this->listen('order', $params);
    }

    public function hookActionOrderStatusPostUpdate($params)
    {
        $this->listen('orderStatus', $params);
    }

    public function hookActionObjectOrderSlipAddAfter($params)
    {
        $this->listen('refund', $params);
    }

    public function hookActionOrderReturn($params)
    {
        $this->listen('orderReturn', $params);
    }

    public function hookActionCustomerAccountAdd($params)
    {
        $this->listen('customer', $params);
    }

    public function hookActionObjectCustomerMessageAddAfter($params)
    {
        $this->listen('customerMessage', $params);
    }

    public function hookActionNewsletterRegistrationAfter($params)
    {
        $this->listen('newsletter', $params);
    }

    public function hookActionUpdateQuantity($params)
    {
        $this->listen('stock', $params);
    }

    /** Retries and the daily summary. Costs one in-memory comparison on a normal page view. */
    public function hookActionFrontControllerInitAfter($params)
    {
        $next = (int) Configuration::getGlobalValue('PUSHIMO_NEXT_RUN');
        if ($next > 0 && $next <= time() && $this->isReady()) {
            PrestaShop\Module\Pushimo\Queue\Deferred::schedule($this);
        }
    }

    /** A problem in Pushimo must never stop an order: every error ends here. */
    private function listen($event, $params)
    {
        if (!$this->isReady()) {
            return;
        }
        try {
            (new PrestaShop\Module\Pushimo\Event\Listener($this))->$event((array) $params);
        } catch (Throwable $e) {
            PrestaShopLogger::addLog('Pushimo: ' . $e->getMessage(), 2, null, 'Module', (int) $this->id, true);
        }
    }
}
