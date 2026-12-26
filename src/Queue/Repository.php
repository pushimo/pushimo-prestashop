<?php
/**
 * Pushimo for PrestaShop
 *
 * @author    Pushimo <support@pushimo.com>
 * @copyright 2026 Pushimo
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

declare(strict_types=1);

namespace PrestaShop\Module\Pushimo\Queue;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * One small table is both the sending queue and the history.
 *
 * Every read passes "false" for PrestaShop's SQL cache, so Memcached or APC
 * can never hide a waiting notification. Times are UTC timestamps.
 */
final class Repository
{
    public const TABLE = 'pushimo_notification';

    /** Rows kept in the history. */
    private const KEEP = 500;

    public static function createTable(): bool
    {
        return \Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_notification` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_shop` INT UNSIGNED NOT NULL,
                `event` VARCHAR(40) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `payload` TEXT NULL,
                `unique_key` CHAR(40) NOT NULL,
                `status` VARCHAR(10) NOT NULL,
                `error` VARCHAR(60) NOT NULL DEFAULT \'\',
                `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `devices` SMALLINT UNSIGNED NULL,
                `claim` CHAR(16) NOT NULL DEFAULT \'\',
                `next_attempt` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_notification`),
                UNIQUE KEY `unique_key` (`unique_key`),
                KEY `queue` (`status`, `next_attempt`),
                KEY `recent` (`event`, `id_shop`, `created_at`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function dropTable(): void
    {
        \Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return bool false when the same notification is already there
     */
    public static function add(int $idShop, string $event, string $title, array $payload, string $unique, string $status, int $nextAttempt = 0, string $error = '', ?int $devices = null): bool
    {
        $db = \Db::getInstance();
        $row = [
            'id_shop' => $idShop,
            'event' => pSQL($event),
            'title' => pSQL($title),
            'payload' => $payload ? $db->escape((string) json_encode($payload), true) : null,
            'unique_key' => pSQL($unique),
            'status' => pSQL($status),
            'error' => pSQL($error),
            'next_attempt' => $nextAttempt,
            'created_at' => time(),
        ];
        if ($devices !== null) {
            $row['devices'] = $devices;
        }
        $db->insert(self::TABLE, $row, true, false, \Db::INSERT_IGNORE);

        return (int) $db->Affected_Rows() > 0;
    }

    public static function count(string $event, int $idShop, int $seconds): int
    {
        return (int) \Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE `event` = \'' . pSQL($event) . '\' AND `id_shop` = ' . $idShop . ' AND `created_at` > ' . (time() - $seconds),
            false
        );
    }

    /**
     * Takes due rows for this process only: two processes can never send the same row.
     *
     * @return list<array<string, mixed>>
     */
    public static function claim(int $limit): array
    {
        $db = \Db::getInstance();
        $now = time();
        // Rows left behind by a process that was stopped while sending.
        $db->update(self::TABLE, ['status' => 'queued', 'claim' => ''], '`status` = \'sending\' AND `next_attempt` < ' . ($now - 600), 0, false, false);

        $claim = bin2hex(random_bytes(8));
        $db->execute(
            'UPDATE `' . _DB_PREFIX_ . self::TABLE . '` SET `status` = \'sending\', `claim` = \'' . $claim . '\', `next_attempt` = ' . $now
            . ' WHERE `status` = \'queued\' AND `next_attempt` <= ' . $now . ' ORDER BY `next_attempt`, `id_notification` LIMIT ' . $limit,
            false
        );
        if ((int) $db->Affected_Rows() < 1) {
            return [];
        }

        return $db->executeS('SELECT * FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE `status` = \'sending\' AND `claim` = \'' . $claim . '\' ORDER BY `id_notification`', true, false) ?: [];
    }

    public static function sent(int $id, ?int $devices): void
    {
        // The text is not needed any more: only the title stays in the history.
        self::set($id, ['status' => 'sent', 'error' => '', 'payload' => null, 'claim' => '', 'devices' => $devices]);
    }

    public static function finish(int $id, string $status, string $error): void
    {
        self::set($id, ['status' => pSQL($status), 'error' => pSQL(mb_substr($error, 0, 60)), 'claim' => '']);
    }

    public static function retry(int $id, int $attempts, int $at, string $error): void
    {
        self::set($id, ['status' => 'queued', 'error' => pSQL(mb_substr($error, 0, 60)), 'attempts' => $attempts, 'next_attempt' => $at, 'claim' => '']);
    }

    /** After reconnecting or when the owner asks: send waiting rows now, and failed ones again. */
    public static function requeue(int $idShop, ?int $id = null): int
    {
        $where = $id === null
            ? '`status` = \'queued\' AND `error` <> \'\''
            : '`status` = \'failed\' AND `payload` IS NOT NULL AND `id_notification` = ' . $id;
        \Db::getInstance()->update(self::TABLE, ['status' => 'queued', 'attempts' => 0, 'next_attempt' => time(), 'created_at' => time()], $where . ' AND `id_shop` = ' . $idShop, 0, false, false);

        return (int) \Db::getInstance()->Affected_Rows();
    }

    public static function nextAttempt(): ?int
    {
        $next = \Db::getInstance()->getValue('SELECT MIN(`next_attempt`) FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE `status` = \'queued\'', false);

        return $next === false || $next === null ? null : (int) $next;
    }

    /**
     * @param int[] $idShops
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public static function history(array $idShops, string $status, int $page, int $perPage): array
    {
        $where = ' FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE `id_shop` IN (' . implode(',', array_map('intval', $idShops ?: [0])) . ')';
        if ($status === 'problem') {
            $where .= ' AND `status` IN (\'failed\', \'blocked\')';
        }
        $db = \Db::getInstance();

        return [
            'rows' => $db->executeS('SELECT `id_notification`, `id_shop`, `event`, `title`, `status`, `error`, `devices`, `next_attempt`, `created_at`, `payload` IS NOT NULL AS `can_retry`' . $where . ' ORDER BY `id_notification` DESC LIMIT ' . (max(0, $page - 1) * $perPage) . ', ' . $perPage, true, false) ?: [],
            'total' => (int) $db->getValue('SELECT COUNT(*)' . $where, false),
        ];
    }

    /** @param int[] $idShops */
    public static function clear(array $idShops): void
    {
        \Db::getInstance()->delete(self::TABLE, '`status` IN (\'sent\', \'failed\', \'blocked\') AND `id_shop` IN (' . implode(',', array_map('intval', $idShops ?: [0])) . ')', 0, false);
    }

    public static function trim(): void
    {
        $db = \Db::getInstance();
        $row = $db->executeS('SELECT `id_notification` FROM `' . _DB_PREFIX_ . self::TABLE . '` ORDER BY `id_notification` DESC LIMIT ' . self::KEEP . ', 1', true, false);
        $last = (int) ($row[0]['id_notification'] ?? 0);
        if ($last > 0) {
            $db->delete(self::TABLE, '`id_notification` <= ' . $last . ' AND `status` NOT IN (\'queued\', \'sending\')', 0, false);
        }
    }

    /** @param array<string, mixed> $values already escaped */
    private static function set(int $id, array $values): void
    {
        \Db::getInstance()->update(self::TABLE, $values, '`id_notification` = ' . $id, 0, true, false);
    }
}
