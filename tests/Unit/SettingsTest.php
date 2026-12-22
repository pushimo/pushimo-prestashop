<?php

declare(strict_types=1);

namespace PrestaShop\Module\Pushimo\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PrestaShop\Module\Pushimo\Settings;

final class SettingsTest extends TestCase
{
    protected function setUp(): void
    {
        \Configuration::$values = ['PS_SHOP_NAME' => 'My shop', 'PS_OS_PAYMENT' => 2, 'PS_OS_DELIVERED' => 5, 'PS_OS_CANCELED' => 6];
    }

    public function testDefaults(): void
    {
        $settings = new Settings();
        self::assertTrue($settings->isOn('order.new'));
        self::assertFalse($settings->isOn('report.daily'));
        self::assertFalse($settings->isOn('unknown'));
        self::assertSame([2, 5, 6], $settings->statuses());
        self::assertSame('My shop', $settings->source());
        self::assertFalse($settings->get('customer_details'));
    }

    public function testBadValuesAreCleaned(): void
    {
        (new Settings())->save([
            'source' => " <b>Shop</b>\n one ",
            'min_total' => '-5',
            'statuses' => ['3', 'x', '3', '-0'],
            'low_stock' => '999999999',
            'devices' => ['dev_01MAF9H37PFNKXX33DCVW42R36', "' OR 1=1", ['x']],
            'quiet_from' => 40,
            'summary_hour' => -2,
        ]);
        $settings = new Settings();
        self::assertSame('Shop one', $settings->source());
        self::assertEquals(0, $settings->get('min_total'));
        self::assertSame([3], $settings->statuses());
        self::assertSame(100000, $settings->get('low_stock'));
        self::assertSame(['dev_01MAF9H37PFNKXX33DCVW42R36'], $settings->get('devices'));
        self::assertSame(23, $settings->get('quiet_from'));
        self::assertSame(0, $settings->get('summary_hour'));
    }

    public function testBrokenStoredValueFallsBackToDefaults(): void
    {
        \Configuration::$values += ['PUSHIMO_OPTIONS' => '{broken', 'PUSHIMO_EVENTS' => '1'];
        self::assertSame(5, (new Settings())->get('low_stock'));
        self::assertTrue((new Settings())->isOn('order.new'));
    }

    #[DataProvider('quietHours')]
    public function testQuietHours(int $from, int $to, string $now, string $priority, ?string $until): void
    {
        $settings = new Settings();
        $settings->save(['quiet' => true, 'quiet_from' => $from, 'quiet_to' => $to]);
        $end = $settings->quietUntil($priority, new \DateTimeImmutable($now));
        self::assertSame($until, $end === null ? null : date('Y-m-d H:i', $end));
    }

    /** @return iterable<string, array{int, int, string, string, ?string}> */
    public static function quietHours(): iterable
    {
        yield 'before midnight' => [22, 7, '2026-01-10 23:15', 'normal', '2026-01-11 07:00'];
        yield 'after midnight' => [22, 7, '2026-01-11 03:00', 'normal', '2026-01-11 07:00'];
        yield 'day time' => [22, 7, '2026-01-11 07:00', 'normal', null];
        yield 'same day' => [12, 14, '2026-01-11 12:00', 'low', '2026-01-11 14:00'];
        yield 'high priority' => [22, 7, '2026-01-10 23:15', 'high', null];
        yield 'empty range' => [7, 7, '2026-01-10 07:15', 'normal', null];
    }
}
