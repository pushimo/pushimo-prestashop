<?php

declare(strict_types=1);

namespace PrestaShop\Module\Pushimo\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PrestaShop\Module\Pushimo\Config;
use PrestaShop\Module\Pushimo\Connection;
use PrestaShop\Module\Pushimo\ConnectionError;
use Pushimo\Exception\PushimoException;

final class ConnectionTest extends TestCase
{
    private const KEY = 'pak_live_aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    protected function setUp(): void
    {
        \Configuration::$values = [];
    }

    #[DataProvider('badKeys')]
    public function testBadKeysAreRefusedBeforeAnyRequest(string $key, string $reason): void
    {
        try {
            (new Connection())->connectWithPasted($key);
            self::fail();
        } catch (ConnectionError $e) {
            self::assertSame($reason, $e->reason);
        }
        self::assertFalse((new Connection())->isConnected());
    }

    /** @return iterable<array{string, string}> */
    public static function badKeys(): iterable
    {
        yield ['', 'invalid_key'];
        yield ['pushimo-ABCDE-ABCDE-ABCDE-ABCDE', 'user_key'];
        yield ['pwk_live_aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa', 'invalid_key'];
        yield [self::KEY . 'a', 'invalid_key'];
    }

    public function testBrokenDashboardCodeIsRefusedBeforeAnyRequest(): void
    {
        $this->expectExceptionObject(new ConnectionError('bad_code'));
        (new Connection())->connectWithPasted(' pcc_tooshort ');
    }

    public function testAnythingElsePastedIsTreatedAsAKey(): void
    {
        $this->expectExceptionObject(new ConnectionError('user_key'));
        (new Connection())->connectWithPasted('PUSHIMO-ABCDE-ABCDE-ABCDE-ABCDE');
    }

    public function testStoredKey(): void
    {
        \Configuration::$values[Config::API_KEY] = (new \PhpEncryption(''))->encrypt(self::KEY);
        $connection = new Connection();
        self::assertSame(self::KEY, $connection->key());
        self::assertSame('••••aaaa', $connection->hint());

        \Configuration::$values[Config::API_KEY] = 'moved to another server';
        self::assertTrue($connection->isConnected());
        self::assertNull($connection->key());
    }

    public function testPauseStartsAndEnds(): void
    {
        \Configuration::$values[Config::API_KEY] = (new \PhpEncryption(''))->encrypt(self::KEY);
        $connection = new Connection();
        self::assertNull($connection->pause());

        self::assertSame('quota', $connection->noteError(self::KEY, self::error(402, 'quota_exceeded', ['resets_at' => gmdate('c', time() + 60)])));
        self::assertSame('quota', $connection->pause());
        $connection->noteError(self::KEY, self::error(402, 'quota_exceeded', ['resets_at' => gmdate('c', time() - 1)]));
        self::assertNull($connection->pause());

        $connection->noteError(self::KEY, self::error(401, 'invalid_api_key'));
        self::assertSame('auth', $connection->pause());
        self::assertNull($connection->noteError(self::KEY, self::error(500, 'server_error')));
        self::assertSame('auth', $connection->pause());

        $connection->noteSuccess(self::KEY, null);
        self::assertNull($connection->pause());
        self::assertStringNotContainsString(self::KEY, (string) json_encode(\Configuration::$values));
    }

    public function testStateWorksOnce(): void
    {
        $state = str_repeat('a', 48);
        $save = static fn (int $expires) => \Configuration::$values[Config::CONNECT] = json_encode(['state' => hash('sha256', $state), 'expires' => $expires, 'shop' => 1, 'group' => 0, 'back' => (new \PhpEncryption(''))->encrypt('http://localhost/admin')]);
        $connection = new Connection();
        self::assertNull($connection->takeState(''));

        $save(time() + 10);
        self::assertNull($connection->takeState('wrong'));
        self::assertSame('http://localhost/admin', $connection->takeState($state)['back'] ?? null);
        self::assertNull($connection->takeState($state));

        $save(time() - 1);
        self::assertNull($connection->takeState($state));
    }

    /** @param array<string, mixed> $details */
    private static function error(int $status, string $code, array $details = []): PushimoException
    {
        return new PushimoException($code, $code, $status, $details);
    }
}
