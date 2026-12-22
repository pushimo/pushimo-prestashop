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

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Notification texts use the shop's default language, whatever language the customer is browsing in. */
final class Text
{
    public readonly int $idLang;
    private readonly string $locale;

    public function __construct(private readonly \Pushimo $module, int $idShop)
    {
        $this->idLang = (int) \Configuration::get('PS_LANG_DEFAULT', null, null, $idShop);
        $this->locale = (string) (new \Language($this->idLang))->locale;
    }

    /** @param array<string, string|int> $parameters */
    public function trans(string $id, array $parameters = []): string
    {
        $context = \Context::getContext();
        if ($this->locale === '' || (isset($context->language) && $context->language->locale === $this->locale)) {
            return $this->module->translate($id, $parameters);
        }

        return $context->getTranslatorFromLocale($this->locale)->trans($id, $parameters, 'Modules.Pushimo.Admin', $this->locale);
    }

    public function price(float $amount, int $idCurrency): string
    {
        $iso = (string) \Currency::getIsoCodeById($idCurrency);
        try {
            $context = \Context::getContext();
            $locale = $context->getCurrentLocale();
            if ($locale !== null) {
                return $locale->formatPrice($amount, $iso);
            }
        } catch (\Throwable) {
            // Fall through: the plain format is always readable.
        }

        return number_format($amount, 2, '.', ' ') . ' ' . $iso;
    }
}
