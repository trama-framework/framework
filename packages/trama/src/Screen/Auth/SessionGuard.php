<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use Illuminate\Contracts\Cache\Factory as Cache;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\Session;
use Trama\Record\Recording;
use Trama\Record\Recordings;
use Trama\Record\SessionEnd;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;

/**
 * The rules of a session in a panel: whether the one a visitor has is still
 * good, the exchange of a token close to its end, and what happens when the
 * API refuses a token. A page and each block of it ask here, each for itself:
 * nothing is remembered from one question to the next.
 *
 * @internal
 */
final readonly class SessionGuard
{
    /** The name, in the query of the login, of the address the person was going to. */
    public const string REDIRECT_TO = 'redirectTo';

    public function __construct(
        private Authenticators $authenticators,
        private Recordings $recordings,
        private PanelSessions $sessions,
        private UrlGenerator $url,
        private Cache $cache,
    ) {}

    /**
     * The session the visitor has in this panel, when it is still good. A
     * token close to its end is exchanged first. Null means the person has to
     * sign in.
     *
     * When the visitor had a session and it is no longer good, the record of
     * the request is told why: the token passed its end, or it was close to
     * it and could not be exchanged. Somebody who had no session ended none.
     */
    public function sessionOf(Request $request, Panel $panel): ?Session
    {
        // Built for this request: an exchange of the token is in its record, with its trace id.
        $recording = $this->recordings->of($request, $panel::class);
        $authenticator = $this->authenticators->of($panel, $recording);

        if ($authenticator === null) {
            return null;
        }

        $key = PanelRoutes::key($panel);
        $session = $this->sessions->of($request, $key);

        if ($session !== null && $this->secondsLeft($session) < $authenticator->resolvedConfig()->session->resolvedRefreshWhenSecondsLeft()) {
            $session = $this->renewed($request, $key, $authenticator, $recording);
        }

        // Whatever it has now, a token past its end is no session.
        if ($session !== null && $this->secondsLeft($session) <= 0) {
            // It is forgotten, as a session that ends any other way: the next request finds nobody, and no session ending again.
            $this->sessions->forget($request, $key);
            $recording->sessionEnded(SessionEnd::Expired);

            return null;
        }

        return $session;
    }

    /**
     * What is left after the API refused a token in the middle of a request.
     * When another request exchanged the token meanwhile, the person is still
     * signed in, and the new session is returned. Otherwise the session is
     * over: it is forgotten, the record is told the API refused it, and null
     * is returned.
     *
     * @param  Recording  $recording  the record of what was being done with the token: of the page, or of the block
     */
    public function afterTheApiRefused(Request $request, Panel $panel, Session $used, Recording $recording): ?Session
    {
        $key = PanelRoutes::key($panel);
        $renewed = $this->sessions->opened($this->cache->store()->get($this->shared($request, $key)));

        if ($renewed !== null && $renewed->token !== $used->token) {
            $this->sessions->put($request, $key, $renewed);

            return $renewed;
        }

        $this->sessions->forget($request, $key);
        $recording->sessionEnded(SessionEnd::Refused);

        return null;
    }

    /**
     * The address of the login of the panel, for a request that has no good
     * session. An address that was being read goes with it, in the query, and
     * the login reads it there: nothing about it is kept in the session.
     * Anything else that was asked, such as the update of a block, has no
     * address to come back to.
     */
    public function loginUrl(Request $request, Panel $panel): string
    {
        $login = $this->url->route('trama.'.PanelRoutes::key($panel).'.login');

        return $request->isMethod('GET')
            ? $login.'?'.self::REDIRECT_TO.'='.rawurlencode($request->getRequestUri())
            : $login;
    }

    /**
     * The address to send a person to after a login, out of what came in the
     * query, or null when it is not an address of this panel. It comes from
     * the browser, so it is taken for nothing until it is checked: a path and
     * only a path, under the path of the panel.
     */
    public function redirectTo(mixed $asked, Panel $panel): ?string
    {
        if (! is_string($asked) || $asked === '' || $asked[0] !== '/') {
            return null;
        }

        // No host ("//host", "/\\host"), nothing a browser reads as one, and nothing that is not text.
        if (str_starts_with($asked, '//') || str_contains($asked, '\\') || preg_match('/[\x00-\x20\x7F]/', $asked) === 1) {
            return null;
        }

        $path = (string) strtok($asked, '?#');

        // A browser walks up with "..", written as it is or encoded, and would leave the panel.
        foreach (explode('/', $path) as $segment) {
            if (in_array(strtolower(str_ireplace('%2e', '.', $segment)), ['.', '..'], true)) {
                return null;
            }
        }

        // Under the panel at the edge of a segment: "/admin" and "/admin/...", never "/administrator".
        $panelPath = rtrim((string) parse_url($this->url->route('trama.'.PanelRoutes::key($panel).'.home'), PHP_URL_PATH), '/');

        return $path === $panelPath || str_starts_with($path, $panelPath.'/') ? $asked : null;
    }

    /**
     * The session with a new token. Two requests of the same person can get
     * here together, and the second would use a token the first has just made
     * worthless, so only one exchanges and the other takes what it got.
     */
    private function renewed(Request $request, string $key, Authenticator $authenticator, Recording $recording): ?Session
    {
        $shared = $this->shared($request, $key);
        $store = $this->cache->store()->getStore();

        $renew = function () use ($request, $key, $authenticator, $shared, $recording): ?Session {
            $already = $this->sessions->opened($this->cache->store()->get($shared));

            if ($already !== null) {
                $this->sessions->put($request, $key, $already);

                return $already;
            }

            $current = $this->sessions->of($request, $key);

            if ($current === null) {
                return null;
            }

            // Past its end before anything was asked of the API: there is nothing left to exchange.
            if ($this->secondsLeft($current) <= 0) {
                $this->sessions->forget($request, $key);
                $recording->sessionEnded(SessionEnd::Expired);

                return null;
            }

            try {
                $new = $authenticator->refresh($current);

                // This login has no exchange: the token is used until its end.
                if ($new === null) {
                    return $current;
                }
            } catch (UnauthenticatedException) {
                // Close to its end, and the API refused to exchange it.
                $this->sessions->forget($request, $key);
                $recording->sessionEnded(SessionEnd::NotRenewed);

                return null;
            } catch (ApiException) {
                // The API could not exchange it now. The token still works until its end.
                return $current;
            }

            // An exchange gives a new token to the same person, never another person.
            if ($new->user->id !== $current->user->id) {
                $this->sessions->forget($request, $key);
                $recording->sessionEnded(SessionEnd::NotRenewed);

                return null;
            }

            $this->sessions->put($request, $key, $new);

            // A request that started with the old token finds the new one here
            // for as long as the old one could still have been in use.
            $this->cache->store()->put($shared, $this->sessions->sealed($new), max(60, $this->secondsLeft($current)));

            return $new;
        };

        if (! $store instanceof LockProvider) {
            return $renew();
        }

        try {
            $renewed = $store->lock("{$shared}:lock", 15)->block(10, $renew);

            return $renewed instanceof Session ? $renewed : null;
        } catch (LockTimeoutException) {
            return $this->sessions->of($request, $key);
        }
    }

    /**
     * Where a new session is left for the other requests of the same visitor.
     * The id of the session is not written as it is: whoever reads the cache
     * learns nothing from the key.
     */
    private function shared(Request $request, string $key): string
    {
        return 'trama:renewed:'.hash('sha256', $request->session()->getId()).":{$key}";
    }

    private function secondsLeft(Session $session): int
    {
        // A session with no end known is never close to it, and is over when the API says so.
        return $session->expiresAt === null
            ? PHP_INT_MAX
            : $session->expiresAt->getTimestamp() - Authenticator::now()->getTimestamp();
    }
}
