<?php

/** Unit tests run without PrestaShop: only the few classes they need are replaced. */
declare(strict_types=1);

define('_PS_VERSION_', '9.0.0');
define('_DB_PREFIX_', 'ps_');
define('_NEW_COOKIE_KEY_', 'test');

final class Configuration
{
    /** @var array<string, mixed> */
    public static array $values = [];

    public static function get(string $name, ?int $lang = null, ?int $group = null, ?int $shop = null): mixed
    {
        return self::$values[$name] ?? false;
    }

    public static function getGlobalValue(string $name): mixed
    {
        return self::$values[$name] ?? false;
    }

    public static function updateValue(string $name, mixed $value): bool
    {
        self::$values[$name] = $value;

        return true;
    }

    public static function updateGlobalValue(string $name, mixed $value): bool
    {
        return self::updateValue($name, $value);
    }
}

/** Reversible stand-in for PrestaShop's encryption. */
final class PhpEncryption
{
    public function __construct(string $key)
    {
    }

    public function encrypt(string $text): string
    {
        return strrev(base64_encode($text));
    }

    public function decrypt(string $text): string|false
    {
        return base64_decode(strrev($text), true);
    }
}

require dirname(__DIR__) . '/vendor/autoload.php';
