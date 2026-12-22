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

/** One notification, ready to be queued. */
final class Message
{
    public function __construct(
        public readonly string $event,
        public readonly int $idShop,
        public readonly string $title,
        public readonly string $text,
        /** What makes this notification unique, for example "42" for order 42. */
        public readonly string $unique,
    ) {
    }

    /** One clean line of plain text: no tags, no control characters, limited length. */
    public static function line(string $text, int $max): string
    {
        $text = strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')); // In this order: an encoded tag must not come back.
        $text = trim(preg_replace('/[\s\p{Cc}]+/u', ' ', $text) ?? '');

        return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)) . '…' : $text;
    }

    /** @param array<string|null> $parts */
    public static function join(array $parts): string
    {
        return implode(' · ', array_filter($parts, static fn (?string $p): bool => $p !== null && $p !== ''));
    }
}
