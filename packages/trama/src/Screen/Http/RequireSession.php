<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Closure;
use Illuminate\Contracts\Cache\Factory as Cache;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\Session;
use Trama\Instantiator;
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;

/**
 * Lets a request into a panel that has a login only with a session that is
 * still good, exchanges the token when it is close to its end, and sends the
 * person to the login otherwise, to be brought back afterwards.
 *
 * @internal
 */
final readonly class RequireSession
{
    /** Where the session of the request is kept, for whoever serves it. */
    public const string ATTRIBUTE = 'trama.session';

    public function __construct(
        private Instantiator $instantiator,
        private PanelSessions $sessions,
        private UrlGenerator $url,
        private Cache $cache,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $panelClass = $request->route('panelClass');

        if (! is_string($panelClass) || ! is_a($panelClass, Panel::class, true)) {
            return $next($request);
        }

        $panel = $this->instantiator->make($panelClass);
        $authenticatorClass = $panel->authenticator();

        if ($authenticatorClass === null) {
            return $next($request);
        }

        $key = PanelRoutes::key($panel);
        $authenticator = $this->instantiator->make($authenticatorClass);
        $session = $this->sessions->of($request, $key);

        if ($session !== null && $this->secondsLeft($session) < $authenticator->refreshWhenSecondsLeft()) {
            $session = $this->renewed($request, $key, $authenticator);
        }

        if ($session === null || $this->secondsLeft($session) <= 0) {
            return $this->toLogin($request, $key);
        }

        $request->attributes->set(self::ATTRIBUTE, $session);

        $response = $next($request);

        // The API said, in the middle of the request, that the session is no longer good.
        if (property_exists($response, 'exception') && $response->exception instanceof UnauthenticatedException) {
            return $this->afterTheApiRefused($request, $key, $session, $response);
        }

        return $response;
    }

    /**
     * The session with a new token. Two requests of the same person can get
     * here together, and the second would use a token the first has just made
     * worthless, so only one exchanges and the other takes what it got.
     */
    private function renewed(Request $request, string $key, Authenticator $authenticator): ?Session
    {
        $shared = $this->shared($request, $key);
        $store = $this->cache->store()->getStore();

        $renew = function () use ($request, $key, $authenticator, $shared): ?Session {
            $already = $this->sessions->opened($this->cache->store()->get($shared));

            if ($already !== null) {
                $this->sessions->put($request, $key, $already);

                return $already;
            }

            $current = $this->sessions->of($request, $key);

            if ($current === null || $this->secondsLeft($current) <= 0) {
                return null;
            }

            try {
                $new = $authenticator->refresh($current);

                // This login has no exchange: the token is used until its end.
                if ($new === null) {
                    return $current;
                }
            } catch (UnauthenticatedException) {
                $this->sessions->forget($request, $key);

                return null;
            } catch (ApiException) {
                // The API could not exchange it now. The token still works until its end.
                return $current;
            }

            // An exchange gives a new token to the same person, never another person.
            if ($new->user->id !== $current->user->id) {
                $this->sessions->forget($request, $key);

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
     * When another request exchanged the token while this one was running, the
     * person is still signed in: the same address is asked for again. Otherwise
     * the session is over.
     */
    private function afterTheApiRefused(Request $request, string $key, Session $used, Response $response): Response
    {
        $renewed = $this->sessions->opened($this->cache->store()->get($this->shared($request, $key)));

        if ($renewed !== null && $renewed->token !== $used->token) {
            $this->sessions->put($request, $key, $renewed);

            // Reading can be asked for again. Anything else is answered as it failed, and the person stays in.
            return $request->isMethod('GET') ? new RedirectResponse($request->getRequestUri()) : $response;
        }

        $this->sessions->forget($request, $key);

        return $this->toLogin($request, $key);
    }

    private function toLogin(Request $request, string $key): Response
    {
        // Only an address that was read is worth going back to.
        if ($request->isMethod('GET')) {
            $request->session()->put("trama.intended.{$key}", $request->getRequestUri());
        }

        return new RedirectResponse($this->url->route("trama.{$key}.login"));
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
