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

use Pushimo\Client;
use Pushimo\Exception\PushimoException;
use Pushimo\Http\CurlTransport;
use Pushimo\Http\Request;
use Pushimo\Model\Quota;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The link between a shop and a Pushimo account: one API key, stored encrypted,
 * plus a small cache of the account (plan, usage, phones) for the dashboard.
 */
final class Connection
{
    private const KEY_PATTERN = '/^pak_live_[A-Za-z0-9]{32}$/';

    public function key(?int $idShop = null): ?string
    {
        $stored = $this->stored($idShop);
        if ($stored === '') {
            return null;
        }
        try {
            $key = $this->cipher()->decrypt($stored);
        } catch (\Throwable) {
            return null; // The shop's secret key changed, for example after a migration.
        }

        return \is_string($key) && preg_match(self::KEY_PATTERN, $key) === 1 ? $key : null;
    }

    public function isConnected(?int $idShop = null): bool
    {
        return $this->stored($idShop) !== '';
    }

    public function hint(?int $idShop = null): string
    {
        $key = $this->key($idShop);

        return $key === null ? '' : '••••' . substr($key, -4);
    }

    public function client(string $key, bool $quick = false): Client
    {
        return new Client($key, [
            'base_url' => Config::apiUrl(),
            'timeout' => $quick ? 3 : 10,
            'connect_timeout' => $quick ? 2 : 5,
            'max_retries' => 0, // The queue does the retries; nothing here may wait.
            'app_info' => 'pushimo-prestashop/' . Config::VERSION,
        ]);
    }

    // ------------------------------------------------------------ connect

    /** What the owner pasted: the one-time code of their Pushimo dashboard, or an API key. */
    public function connectWithPasted(string $value): void
    {
        $value = trim($value);
        if (!str_starts_with($value, 'pcc_')) {
            // Swapped for a key of this shop, which uses the website plan. The pasted key is not kept.
            $this->connectWith([], self::checked($value));

            return;
        }
        try {
            $this->connectWithCode($value);
        } catch (ConnectionError $e) {
            throw \in_array($e->reason, ['invalid_token', 'unprocessable'], true) ? new ConnectionError('bad_code', $e) : $e;
        }
    }

    /** An API key that looks right, before anything is sent. */
    private static function checked(string $key): string
    {
        if (stripos($key, 'PUSHIMO-') === 0) {
            throw new ConnectionError('user_key');
        }
        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            throw new ConnectionError('invalid_key');
        }

        return $key;
    }

    /** Saves this shop's key for the current shop context, once Pushimo has accepted it. */
    private function save(string $key): void
    {
        try {
            $this->refresh($key);
        } catch (PushimoException $e) {
            throw new ConnectionError($e->errorCode, $e);
        }
        $this->refreshHealth($key);
        \Configuration::updateValue(Config::API_KEY, $this->cipher()->encrypt($key));
        \Configuration::updateValue(Config::ORIGIN, 'connect');
        foreach (\Shop::getContextListShopID() as $idShop) {
            Queue\Repository::requeue((int) $idShop);
        }
        Queue\Deferred::remindAt(time());
    }

    /**
     * Address of the approval page on pushimo.com. The secret "state" is kept here
     * and accepted once, within 15 minutes. The back office address is not shared.
     */
    public function startUrl(string $adminUrl): string
    {
        $context = \Context::getContext();
        $state = bin2hex(random_bytes(24));
        \Configuration::updateGlobalValue(Config::CONNECT, json_encode([
            'state' => hash('sha256', $state),
            'expires' => time() + 900,
            'shop' => (int) \Shop::getContextShopID(true),
            'group' => (int) \Shop::getContextShopGroupID(true),
            'back' => $this->cipher()->encrypt($adminUrl),
        ]));
        $return = $context->link->getModuleLink('pushimo', 'connect', [], null, null, (int) $context->shop->id);

        return Config::link('connect') . '?' . http_build_query([
            'platform' => 'prestashop',
            'host' => self::host($return),
            'site_uuid' => (string) \Configuration::getGlobalValue(Config::UUID),
            'site_name' => mb_substr((string) \Configuration::get('PS_SHOP_NAME'), 0, 100),
            'return' => $return,
            'state' => $state,
        ]);
    }

    /** @return array{shop: int, group: int, back: string}|null the request this state belongs to */
    public function takeState(string $state): ?array
    {
        $saved = json_decode((string) \Configuration::getGlobalValue(Config::CONNECT), true);
        if (!\is_array($saved) || $state === '' || !hash_equals((string) ($saved['state'] ?? ''), hash('sha256', $state))) {
            return null;
        }
        \Configuration::updateGlobalValue(Config::CONNECT, '');
        if ((int) ($saved['expires'] ?? 0) < time()) {
            return null;
        }

        return ['shop' => (int) $saved['shop'], 'group' => (int) $saved['group'], 'back' => (string) $this->cipher()->decrypt((string) $saved['back'])];
    }

    /** Swaps a one-time code for this shop's own API key: psc_ from one-click connect, pcc_ from the dashboard. */
    public function connectWithCode(string $code): void
    {
        $pasted = str_starts_with($code, 'pcc_');
        if (preg_match('/^p[cs]c_[A-Za-z0-9]{32}$/', $code) !== 1) {
            throw new ConnectionError($pasted ? 'bad_code' : 'invalid_code');
        }
        $this->connectWith(['connect_code' => $code]);
    }

    /**
     * Asks Pushimo for this shop's own key and saves it.
     *
     * @param array<string, string> $proof the one-time code, or nothing with an API key
     */
    private function connectWith(array $proof, ?string $ownKey = null): void
    {
        $data = $this->call('POST', $ownKey, $proof + ['platform' => 'prestashop', 'shop_url' => \Context::getContext()->shop->getBaseURL(true)]);
        $key = $data['api_key'] ?? null;
        if (!\is_string($key)) {
            throw new ConnectionError('invalid_response');
        }
        $shared = \Configuration::getGlobalValue(Config::ORIGIN) === 'connect' ? (string) \Configuration::getGlobalValue(Config::API_KEY) : '';
        $this->save(self::checked($key));
        if ($shared !== '' && \Shop::getContext() !== \Shop::CONTEXT_ALL && !$this->accepted($shared)) {
            // Pushimo keeps one key per shop address. The key shared by the other shops was replaced: give them the new one.
            \Configuration::updateGlobalValue(Config::API_KEY, $this->cipher()->encrypt($key));
        }
    }

    private function accepted(string $stored): bool
    {
        try {
            $this->client((string) $this->cipher()->decrypt($stored))->account();
        } catch (PushimoException $e) {
            return $e->httpStatus !== 401 && $e->httpStatus !== 403;
        }

        return true;
    }

    /** Forgets the key of the current shop context. Settings are kept. */
    public function disconnect(): void
    {
        $key = $this->key();
        $origin = \Configuration::get(Config::ORIGIN);
        \Configuration::deleteFromContext(Config::API_KEY);
        \Configuration::deleteFromContext(Config::ORIGIN);
        if (\Shop::getContext() === \Shop::CONTEXT_ALL) {
            // deleteFromContext() does nothing for "all shops".
            \Configuration::deleteByName(Config::API_KEY);
            \Configuration::deleteByName(Config::ORIGIN);
        } elseif ($this->key() === $key) {
            throw new ConnectionError('shared_key');
        }
        // In a multistore another shop may still use the same key.
        if ($key !== null && $origin === 'connect' && !$this->inUse($key)) {
            $this->delete($key);
        }
    }

    /** Deletes the key on Pushimo when one-click connect created it. A pasted key may be used elsewhere, so it stays. */
    public function revoke(?int $idShop): void
    {
        $origin = $idShop === null ? \Configuration::get(Config::ORIGIN) : \Configuration::get(Config::ORIGIN, null, null, $idShop);
        $key = $this->key($idShop);
        if ($origin !== 'connect' || $key === null) {
            return;
        }
        $this->delete($key);
    }

    private function inUse(string $key): bool
    {
        foreach (\Shop::getShops(false, null, true) as $idShop) {
            if ($this->key((int) $idShop) === $key) {
                return true;
            }
        }

        return false;
    }

    private function delete(string $key): void
    {
        try {
            $this->call('DELETE', $key, null);
        } catch (ConnectionError) {
            // Offline or already deleted: the shop is disconnected on this side anyway.
        }
    }

    // ------------------------------------------------------------ account

    /** @return array<string, mixed>|null plan, usage and phones as last seen */
    public function account(?int $idShop = null): ?array
    {
        $key = $this->key($idShop);

        return $key === null ? null : ($this->accounts()[self::id($key)] ?? null);
    }

    /**
     * Asks Pushimo for the account and remembers the answer.
     *
     * @throws PushimoException
     */
    public function refresh(string $key): void
    {
        try {
            $account = $this->client($key)->account();
        } catch (PushimoException $e) {
            $this->noteError($key, $e);
            throw $e;
        }
        $use = $account->entitlements;
        $full = $use->notificationLimit !== null && $use->notificationsUsed >= $use->notificationLimit * ($account->paid ? 1.2 : 1);
        $this->remember($key, [
            'name' => $account->name,
            'plan' => $account->planName,
            'paid' => $account->paid,
            'limit' => $use->notificationLimit,
            'used' => $use->notificationsUsed,
            'reset' => $use->periodEnd?->getTimestamp(),
            'devices' => array_map(static fn ($d): array => ['id' => $d->id, 'name' => $d->name, 'on' => $d->pushEnabled], $account->devices),
            'checked' => time(),
            'pause' => $full ? 'quota' : null,
            'pause_until' => $full ? $use->periodEnd?->getTimestamp() : null,
        ]);
    }

    // ------------------------------------------------------------ Website Health Check

    /**
     * What Pushimo last said about the checks of this shop (GET /shops/monitoring), and when it was asked.
     *
     * @return array<string, mixed>
     */
    public function health(?int $idShop = null): array
    {
        return $this->account($idShop)['health'] ?? [];
    }

    /** Asks Pushimo for the last results. Without an answer the known ones stay. */
    public function refreshHealth(string $key): void
    {
        $known = $this->accounts()[self::id($key)]['health'] ?? [];
        try {
            $known = $this->call('GET', $key, null, 'shops/monitoring');
        } catch (ConnectionError) {
            // Pushimo cannot be reached right now: the page still opens.
        }
        $this->remember($key, ['health' => ['checked' => time()] + $known]);
    }

    /**
     * Turns checks on or off. The checks themselves run on Pushimo, never in the shop.
     *
     * @param array<string, bool> $changes "enabled" (up or down), "ssl", "domain"; the others stay as they are
     * @param string[] $devices who gets the alerts, empty for every device
     */
    public function saveHealth(string $key, array $changes, array $devices): void
    {
        $known = $this->accounts()[self::id($key)]['health']['monitoring'] ?? [];
        $answer = $this->call('PUT', $key, $changes + [
            'shop_url' => \Context::getContext()->shop->getBaseURL(true),
            'enabled' => !empty($known['enabled']),
            'devices' => $devices,
        ], 'shops/monitoring');
        $this->remember($key, ['health' => ['checked' => time()] + $answer]);
    }

    public function noteSuccess(string $key, ?Quota $quota): void
    {
        $known = $this->accounts()[self::id($key)] ?? [];
        $new = ['pause' => null, 'pause_until' => null];
        if ($quota !== null) {
            $new += ['limit' => $quota->limit, 'used' => max(0, $quota->limit - $quota->remaining)];
        }
        if (array_intersect_key($known, $new) != $new) {
            $this->remember($key, $new);
        }
    }

    /** @return string|null why sending with this key must stop (auth, suspended, quota), or null */
    public function noteError(string $key, PushimoException $e): ?string
    {
        $reason = match (true) {
            $e->errorCode === 'account_suspended' => 'suspended',
            $e->httpStatus === 401, $e->errorCode === 'api_key_revoked' => 'auth',
            $e->httpStatus === 402 => 'quota',
            default => null,
        };
        if ($reason !== null) {
            $reset = $reason === 'quota' ? strtotime((string) ($e->details['resets_at'] ?? '')) : false;
            $this->remember($key, ['pause' => $reason, 'pause_until' => $reason === 'quota' ? ($reset ?: time() + 3600) : null]);
        }

        return $reason;
    }

    public function pause(?int $idShop = null): ?string
    {
        $account = $this->account($idShop);
        if (empty($account['pause']) || (!empty($account['pause_until']) && $account['pause_until'] <= time())) {
            return null;
        }

        return (string) $account['pause'];
    }

    /** @param array<string, mixed> $values */
    private function remember(string $key, array $values): void
    {
        $accounts = $this->accounts();
        $id = self::id($key);
        $entry = $values + ($accounts[$id] ?? []);
        unset($accounts[$id]);
        // Newest last; keys that are not used any more fall out.
        $accounts = \array_slice($accounts, -19, null, true) + [$id => $entry];
        \Configuration::updateGlobalValue(Config::ACCOUNTS, json_encode($accounts));
    }

    /** @return array<string, array<string, mixed>> */
    private function accounts(): array
    {
        $accounts = json_decode((string) \Configuration::getGlobalValue(Config::ACCOUNTS), true);

        return \is_array($accounts) ? $accounts : [];
    }

    // ------------------------------------------------------------ helpers

    /**
     * The calls the SDK does not have (this shop's key and its checks), over the SDK's transport.
     *
     * @param array<string, mixed>|null $body
     *
     * @return array<string, mixed>
     */
    private function call(string $method, ?string $key, ?array $body, string $path = 'shops/connection'): array
    {
        $headers = ['Accept' => 'application/json', 'User-Agent' => 'pushimo-prestashop/' . Config::VERSION];
        if ($key !== null) {
            $headers['Authorization'] = 'Bearer ' . $key;
        }
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
        }
        try {
            $response = (new CurlTransport())->send(new Request($method, Config::apiUrl() . $path, $headers, $body === null ? null : (string) json_encode($body)), 10, 5);
        } catch (\Throwable $e) {
            throw new ConnectionError('connection_error', $e);
        }
        $json = json_decode($response->body, true);
        if ($response->status < 200 || $response->status > 299) {
            throw new ConnectionError((string) ($json['error']['code'] ?? 'http_' . $response->status));
        }

        return \is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    private function stored(?int $idShop): string
    {
        return (string) ($idShop === null ? \Configuration::get(Config::API_KEY) : \Configuration::get(Config::API_KEY, null, null, $idShop));
    }

    /** PrestaShop's own encryption, with the secret of this installation. */
    private function cipher(): \PhpEncryption
    {
        return new \PhpEncryption(_NEW_COOKIE_KEY_);
    }

    private static function id(string $key): string
    {
        return substr(hash('sha256', $key), 0, 16);
    }

    private static function host(string $url): string
    {
        $parts = parse_url($url);

        return strtolower((string) ($parts['host'] ?? '')) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }
}
