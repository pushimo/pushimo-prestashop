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

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Names of the stored values and addresses used by the module. */
final class Config
{
    public const VERSION = '1.1.0';

    // Per shop: follow the multistore context.
    public const API_KEY = 'PUSHIMO_API_KEY';
    public const ORIGIN = 'PUSHIMO_KEY_ORIGIN';
    public const EVENTS = 'PUSHIMO_EVENTS';
    public const OPTIONS = 'PUSHIMO_OPTIONS';

    // For the whole installation.
    public const ACCOUNTS = 'PUSHIMO_ACCOUNTS';
    public const NEXT_RUN = 'PUSHIMO_NEXT_RUN';
    public const TOKEN = 'PUSHIMO_CRON_TOKEN';
    public const UUID = 'PUSHIMO_UUID';

    public const SUMMARY_DAY = 'PUSHIMO_SUMMARY_DAY';
    public const CONNECT = 'PUSHIMO_CONNECT';
    /** The source each employee used last on "Send a push". */
    public const SOURCES = 'PUSHIMO_SOURCES';

    public const ALL = [self::API_KEY, self::ORIGIN, self::EVENTS, self::OPTIONS, self::ACCOUNTS, self::NEXT_RUN, self::TOKEN, self::UUID, self::SUMMARY_DAY, self::CONNECT, self::SOURCES];

    private const LINKS = [
        'connect' => '/connect-site/',
        'code' => '/dashboard/?tab=sites#connect-code',
        'keys' => '/dashboard/?tab=keys',
        'dashboard' => '/dashboard/',
        'user_key' => '/generate-key/',
        'app' => '/app/',
        'docs' => '/docs/',
        'pricing' => '/pricing/#wordpress-plans',
        'support' => '/contact/',
        'desktop' => '/desktop/',
        'chrome' => '/chrome-extension/',
    ];

    public static function link(string $name): string
    {
        // _PUSHIMO_WEBSITE_URL_ and _PUSHIMO_API_URL_ exist for local development only.
        $base = \defined('_PUSHIMO_WEBSITE_URL_') ? rtrim((string) \constant('_PUSHIMO_WEBSITE_URL_'), '/') : 'https://pushimo.com';

        return $base . self::LINKS[$name];
    }

    public static function apiUrl(): string
    {
        return \defined('_PUSHIMO_API_URL_') ? rtrim((string) \constant('_PUSHIMO_API_URL_'), '/') . '/' : \Pushimo\Client::DEFAULT_BASE_URL;
    }
}
