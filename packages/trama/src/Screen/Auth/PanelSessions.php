<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use DateTimeImmutable;
use Exception;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Http\Request;
use LogicException;
use Trama\Data\Session;
use Trama\Data\User;

/**
 * Where the session of a person is kept on the server, one for each panel:
 * inside the session Laravel keeps for the visitor, with the token encrypted.
 *
 * @internal
 */
final readonly class PanelSessions
{
    public function __construct(
        private Encrypter $encrypter,
        private Repository $config,
    ) {}

    public function of(Request $request, string $panelKey): ?Session
    {
        return $this->opened($this->store($request)->get(self::key($panelKey)));
    }

    public function put(Request $request, string $panelKey, Session $session): void
    {
        // The cookie driver keeps the data in the browser. A token never goes there.
        if ($this->config->get('session.driver') === 'cookie') {
            throw new LogicException(
                'A panel with a login cannot use the "cookie" session driver, which keeps the session in the browser. '
                .'Set SESSION_DRIVER to "file", "redis" or another driver that keeps it on the server.',
            );
        }

        // Two requests of one person are kept from exchanging the same token by
        // a lock and a shared entry in the cache. These two stores have neither.
        if (in_array($this->config->get('cache.stores.'.$this->cacheStore().'.driver'), ['array', 'null'], true)) {
            throw new LogicException(
                'A panel with a login cannot use the "'.$this->cacheStore().'" cache store, which is not shared between requests. '
                .'Set CACHE_STORE to "file", "redis" or another store that is.',
            );
        }

        $this->store($request)->put(self::key($panelKey), $this->sealed($session));
    }

    public function forget(Request $request, string $panelKey): void
    {
        $this->store($request)->forget(self::key($panelKey));
    }

    /**
     * A session as it is kept: plain values, and the token encrypted with the
     * key of the application.
     *
     * @return array<string, mixed>
     */
    public function sealed(Session $session): array
    {
        return [
            'token' => $this->encrypter->encrypt($session->token),
            'expires_at' => $session->expiresAt?->format(DATE_ATOM),
            'user' => ['id' => $session->user->id, 'name' => $session->user->name, 'email' => $session->user->email, 'username' => $session->user->username],
            'scopes' => $session->scopes,
        ];
    }

    /** The session of what was kept, or null when it is not one. */
    public function opened(mixed $sealed): ?Session
    {
        if (! is_array($sealed) || ! is_array($sealed['user'] ?? null) || ! (is_string($sealed['expires_at'] ?? null) || ($sealed['expires_at'] ?? null) === null) || ! is_string($sealed['token'] ?? null)) {
            return null;
        }

        try {
            $token = $this->encrypter->decrypt($sealed['token']);
            $expiresAt = is_string($sealed['expires_at'] ?? null) ? new DateTimeImmutable($sealed['expires_at']) : null;
        } catch (Exception) {
            // Encrypted with another key, or tampered with: there is no session.
            return null;
        }

        $user = $sealed['user'];

        // A session kept before the username was kept has none: it still opens.
        $email = is_string($user['email'] ?? null) && $user['email'] !== '' ? $user['email'] : null;
        $username = is_string($user['username'] ?? null) && $user['username'] !== '' ? $user['username'] : null;

        if (! is_string($token) || ! is_string($user['id'] ?? null) || ! is_string($user['name'] ?? null) || ($email === null && $username === null)) {
            return null;
        }

        return new Session(
            token: $token,
            expiresAt: $expiresAt,
            user: new User($user['id'], $user['name'], $email, $username),
            scopes: array_values(array_filter(is_array($sealed['scopes'] ?? null) ? $sealed['scopes'] : [], is_string(...))),
        );
    }

    private function cacheStore(): string
    {
        $store = $this->config->get('cache.default');

        return is_string($store) ? $store : '';
    }

    public static function key(string $panelKey): string
    {
        return "trama.session.{$panelKey}";
    }

    private function store(Request $request): \Illuminate\Contracts\Session\Session
    {
        if (! $request->hasSession()) {
            throw new LogicException(
                'A panel with a login needs the session of Laravel. Hand its routes to the router in routes/web.php, '
                .'or inside a group with the "web" middleware.',
            );
        }

        return $request->session();
    }
}
