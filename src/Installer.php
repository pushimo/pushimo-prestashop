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

use PrestaShop\Module\Pushimo\Queue\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Table, menu entry and stored values. Uninstalling removes all of them. */
final class Installer
{
    public function __construct(private readonly \Pushimo $module)
    {
    }

    public function install(): bool
    {
        if (!\Configuration::getGlobalValue(Config::UUID)) {
            \Configuration::updateGlobalValue(Config::UUID, bin2hex(random_bytes(16)));
        }
        \Configuration::updateGlobalValue(Config::TOKEN, bin2hex(random_bytes(24)));
        \Configuration::updateGlobalValue(Config::NEXT_RUN, 0);

        return Repository::createTable() && $this->installTab();
    }

    public function uninstall(): void
    {
        $connection = new Connection();
        foreach (\Shop::getShops(false, null, true) as $idShop) {
            $connection->revoke((int) $idShop);
        }
        foreach (Config::ALL as $name) {
            \Configuration::deleteByName($name);
        }
        Repository::dropTable();
        $idTab = (int) \Tab::getIdFromClassName('AdminPushimo');
        if ($idTab > 0) {
            (new \Tab($idTab))->delete();
        }
    }

    private function installTab(): bool
    {
        $idTab = (int) \Tab::getIdFromClassName('AdminPushimo');
        $tab = new \Tab($idTab > 0 ? $idTab : null);
        $tab->class_name = 'AdminPushimo';
        $tab->module = $this->module->name;
        $tab->id_parent = (int) \Tab::getIdFromClassName('AdminParentModulesSf');
        $tab->active = true;
        foreach (\Language::getLanguages(false) as $language) {
            $tab->name[(int) $language['id_lang']] = 'Pushimo';
        }

        return (bool) $tab->save();
    }
}
