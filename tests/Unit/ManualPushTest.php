<?php

declare(strict_types=1);

namespace PrestaShop\Module\Pushimo\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PrestaShop\Module\Pushimo\Admin\ManualPush;

final class ManualPushTest extends TestCase
{
    public function testOnlyPlainTextOfTheRightTypeIsKept(): void
    {
        $in = ManualPush::clean([
            'source' => " My \n <b>shop</b> ",
            'title' => ['not', 'text'],
            'message' => "One\r\nTwo\x07<script>x</script>",
            'priority' => 'urgent',
            'devices' => ['dev_01ARZ3NDEKTSV4RRFFQ69G5FAV', 'dev_01ARZ3NDEKTSV4RRFFQ69G5FAV', "dev_01ARZ3NDEKTSV4RRFFQ69G5FAV\n", '../x', ['a']],
            'todo' => '1',
        ]);

        self::assertSame('My shop', $in['source']);
        self::assertSame('', $in['title']);
        self::assertSame("One\nTwox", $in['message']);
        self::assertSame('normal', $in['priority']);
        self::assertSame(['dev_01ARZ3NDEKTSV4RRFFQ69G5FAV'], $in['devices']);
        self::assertTrue($in['todo']);
    }

    /** @param string[] $schemes */
    #[DataProvider('addresses')]
    public function testAddresses(string $url, array $schemes, bool $good): void
    {
        self::assertSame($good, (new \ReflectionMethod(ManualPush::class, 'isUrl'))->invoke(null, $url, $schemes));
    }

    /** @return iterable<array{string, string[], bool}> */
    public static function addresses(): iterable
    {
        yield ['https://shop.example.com/a?b=c#d', ['https'], true];
        yield ['http://shop.example.com', ['http', 'https'], true];
        yield ['http://shop.example.com/a.png', ['https'], false];
        yield ['javascript:alert(1)', ['http', 'https'], false];
        yield ['//shop.example.com', ['http', 'https'], false];
        yield ['https://user:pass@shop.example.com', ['https'], false];
        yield ['https://shop.example.com/"><b>', ['https'], false];
    }

    public function testNewIdIsUnique(): void
    {
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', ManualPush::newId());
        self::assertNotSame(ManualPush::newId(), ManualPush::newId());
    }
}
