<?php

declare(strict_types=1);

namespace PrestaShop\Module\Pushimo\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Every text of the module exists in every language, with the same placeholders. */
final class TranslationsTest extends TestCase
{
    public function testEveryTextIsTranslated(): void
    {
        $root = dirname(__DIR__, 2);
        $texts = [];
        foreach (['src', 'controllers', 'views/templates'] as $folder) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$folder", \FilesystemIterator::SKIP_DOTS)) as $file) {
                $texts = array_merge($texts, self::texts((string) file_get_contents($file->getPathname())));
            }
        }
        $texts = array_unique(array_merge($texts, self::texts((string) file_get_contents("$root/pushimo.php"))));
        self::assertGreaterThan(100, count($texts));

        $files = glob("$root/translations/*/ModulesPushimoAdmin.*.xlf") ?: [];
        self::assertCount(4, $files);
        foreach ($files as $file) {
            $known = [];
            foreach (simplexml_load_file($file)->file as $part) {
                foreach ($part->body->{'trans-unit'} as $unit) {
                    $known[(string) $unit->source] = (string) $unit->target;
                }
            }
            foreach ($texts as $text) {
                self::assertNotEmpty($known[$text] ?? '', basename($file) . ' misses: ' . $text);
                self::assertSame(self::placeholders($text), self::placeholders($known[$text]), $text);
            }
        }
    }

    /** @return string[] */
    private static function texts(string $code): array
    {
        preg_match_all('/(?:\b(?:trans|t|translate)\(\s*|\{l s=)\'((?:[^\'\\\\]|\\\\.)*)\'/', $code, $found);

        return array_map(static fn (string $t): string => str_replace("\\'", "'", $t), $found[1]);
    }

    /** @return string[] */
    private static function placeholders(string $text): array
    {
        preg_match_all('/%\w+%/', $text, $found);
        sort($found[0]);

        return $found[0];
    }
}
