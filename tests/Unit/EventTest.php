<?php

declare(strict_types=1);

namespace PrestaShop\Module\Pushimo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\Pushimo\Config;
use PrestaShop\Module\Pushimo\Event\Catalog;
use PrestaShop\Module\Pushimo\Event\Message;

final class EventTest extends TestCase
{
    public function testTextIsPlain(): void
    {
        self::assertSame('Hello world & co', Message::line("<b>Hello</b>\r\n\tworld &amp; co", 50));
        self::assertSame('Click', Message::line('&lt;a href="https://example.com"&gt;Click&lt;/a&gt;', 50));
        self::assertSame('ééé…', Message::line('éééééééé', 4));
        self::assertSame('a · b', Message::join(['a', null, '', 'b']));
    }

    public function testCatalog(): void
    {
        foreach (Catalog::EVENTS as $key => $event) {
            self::assertLessThanOrEqual(40, strlen($key));
            self::assertContains($event['priority'], ['low', 'normal', 'high']);
            self::assertContains($event['section'], ['orders', 'customers', 'catalog', 'reports']);
        }
    }

    public function testUninstallKnowsEveryStoredValue(): void
    {
        $names = array_filter((new \ReflectionClass(Config::class))->getConstants(), static fn (mixed $v): bool => is_string($v) && str_starts_with($v, 'PUSHIMO_'));
        self::assertSame([], array_diff($names, Config::ALL));
    }
}
