<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Data\Api\ApiException;
use Trama\Data\Session;
use Trama\Instantiator;
use Trama\Record\Recording;
use Trama\Record\Recordings;
use Trama\Record\SentElsewhere;
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Auth\Authenticators;
use Trama\Screen\Auth\CallbackData;
use Trama\Screen\Auth\Credentials;
use Trama\Screen\Auth\FormAuthenticator;
use Trama\Screen\Auth\LoginViewData;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Auth\RedirectAuthenticator;
use Trama\Screen\Auth\SessionGuard;
use Trama\Screen\Debug\DebugSwitch;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Panel\PanelShell;
use Trama\Screen\Plugin\LedHere;

/**
 * The login page of a panel, and what happens when it is sent, or when the
 * person leaves to sign in somewhere else and comes back.
 *
 * @internal
 */
final readonly class LoginController
{
    /** Attempts for one email, from one address, before a pause. */
    private const int ATTEMPTS = 5;

    /** Attempts from one address, whatever the email, before a pause: one password tried on many people. */
    private const int ATTEMPTS_OF_AN_ADDRESS = 20;

    private const int PAUSE_IN_SECONDS = 60;

    public function __construct(
        private Instantiator $instantiator,
        private Factory $view,
        private UrlGenerator $url,
        private Translator $translator,
        private PanelShell $shell,
        private PanelSessions $sessions,
        private RateLimiter $limiter,
        private SessionGuard $guard,
        private Authenticators $authenticators,
        private Recordings $recordings,
        private DebugSwitch $debug,
        private LedHere $ledHere,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        [$panel, $key, $authenticator] = $this->panel($request);

        $session = $this->sessions->of($request, $key);

        if ($session !== null && ($session->expiresAt === null || $session->expiresAt > Authenticator::now())) {
            return new RedirectResponse($this->guard->redirectTo($request->query(SessionGuard::REDIRECT_TO), $panel) ?? $this->afterLogin($key, $authenticator, $session));
        }

        $email = $request->session()->getOldInput('email');
        $error = $request->session()->get('trama.login.error');

        /** @var view-string $view The analyser does not see the views of a package or of a project. */
        $view = $authenticator->loginView();

        return $this->view->make($view, ['data' => new LoginViewData(
            // Where the person was going travels with the form, in its address.
            action: $this->withRedirectTo($this->url->route($authenticator instanceof RedirectAuthenticator ? "trama.{$key}.login.leave" : "trama.{$key}.login.send"), $request, $panel),
            email: is_string($email) ? $email : '',
            error: is_string($error) ? $error : null,
            shell: $this->shell->data($panel, $this->text('heading')),
        )]);
    }

    public function send(Request $request): RedirectResponse
    {
        [$panel, $key, $authenticator] = $this->panel($request);

        if (! $authenticator instanceof FormAuthenticator) {
            throw new NotFoundHttpException;
        }

        $redirectTo = $this->guard->redirectTo($request->query(SessionGuard::REDIRECT_TO), $panel);

        $email = $request->input('email');
        $password = $request->input('password');
        $email = is_string($email) ? trim($email) : '';
        $password = is_string($password) ? $password : '';

        $required = $authenticator->resolvedConfig()->form->resolvedRequiredFields();

        foreach ($required as $field) {
            $value = $request->input($field);

            if (! is_string($value) || trim($value) === '') {
                return $this->back($request, $panel, $email, $this->text($required === ['email', 'password'] ? 'required' : 'required_fields'), $redirectTo);
            }
        }

        $attempts = 'trama.login.'.sha1($key.'|'.mb_strtolower($email).'|'.$request->ip());
        $attemptsOfTheAddress = $this->attemptsOfTheAddress($request, $key);

        foreach ([[$attempts, self::ATTEMPTS], [$attemptsOfTheAddress, self::ATTEMPTS_OF_AN_ADDRESS]] as [$counter, $limit]) {
            if ($this->limiter->tooManyAttempts($counter, $limit)) {
                return $this->back($request, $panel, $email, $this->text('too_many', ['seconds' => (string) $this->limiter->availableIn($counter)]), $redirectTo);
            }
        }

        // Every attempt counts, and it counts before the API is asked: attempts
        // sent together cannot all slip past the limit, and it does not depend
        // on the status an API answers a wrong password with.
        $this->limiter->hit($attempts, self::PAUSE_IN_SECONDS);
        $this->limiter->hit($attemptsOfTheAddress, self::PAUSE_IN_SECONDS);

        try {
            $session = $authenticator->login(new Credentials($email, $password, $request->except(['_token', SessionGuard::REDIRECT_TO])));
        } catch (ApiException $exception) {
            return $this->back($request, $panel, $email, $exception->getMessage(), $redirectTo);
        }

        $this->limiter->clear($attempts);

        return $this->signedIn($request, $panel, $authenticator, $session, $redirectTo);
    }

    /** Sends the person to sign in somewhere else, with a state that has to come back the same. */
    public function leave(Request $request): RedirectResponse
    {
        [$panel, $key, $authenticator] = $this->panel($request);

        if (! $authenticator instanceof RedirectAuthenticator) {
            throw new NotFoundHttpException;
        }

        $state = Str::random(40);

        // Where the person was going cannot travel through the other site, so
        // it waits here, next to the state and under it: it is read only by
        // the return that brings this same state back, and goes away with it.
        $request->session()->put("trama.login.state.{$key}", [
            'state' => $state,
            'redirectTo' => $this->guard->redirectTo($request->query(SessionGuard::REDIRECT_TO), $panel),
        ]);

        return new RedirectResponse($authenticator->redirectTo($state, $this->url->route("trama.{$key}.login.callback")));
    }

    /** The person came back from signing in somewhere else. */
    public function callback(Request $request): RedirectResponse
    {
        [$panel, $key, $authenticator] = $this->panel($request);

        if (! $authenticator instanceof RedirectAuthenticator) {
            throw new NotFoundHttpException;
        }

        // The query of the return carries a code, sometimes a token. It is read once, here, and taken off the
        // request: the session middleware of Laravel keeps the full address of every page as the previous one.
        $query = $request->query();
        $request->query->replace([]);
        $request->server->set('QUERY_STRING', '');

        // The state is good for one return. Without it, anybody could finish
        // a login in the browser of a person with an answer of their own.
        $left = $request->session()->pull("trama.login.state.{$key}");
        $left = is_array($left) ? $left : [];
        $sent = $left['state'] ?? null;
        $back = $query['state'] ?? null;

        if (! is_string($sent) || ! is_string($back) || ! hash_equals($sent, $back)) {
            return $this->back($request, $panel, '', $this->text('unconfirmed'), null);
        }

        // Checked when the person left, and again now: what the session kept is not trusted more than a query.
        $redirectTo = $this->guard->redirectTo($left['redirectTo'] ?? null, $panel);

        $attemptsOfTheAddress = $this->attemptsOfTheAddress($request, $key);

        if ($this->limiter->tooManyAttempts($attemptsOfTheAddress, self::ATTEMPTS_OF_AN_ADDRESS)) {
            return $this->back($request, $panel, '', $this->text('too_many', ['seconds' => (string) $this->limiter->availableIn($attemptsOfTheAddress)]), $redirectTo);
        }

        $this->limiter->hit($attemptsOfTheAddress, self::PAUSE_IN_SECONDS);

        try {
            $session = $authenticator->loginFromCallback(new CallbackData($query, $this->url->route("trama.{$key}.login.callback")));
        } catch (ApiException $exception) {
            return $this->back($request, $panel, '', $exception->getMessage(), $redirectTo);
        }

        return $this->signedIn($request, $panel, $authenticator, $session, $redirectTo);
    }

    /**
     * @param  ?string  $redirectTo  where the person was going, already checked to be an address of this panel
     */
    private function signedIn(Request $request, Panel $panel, Authenticator $authenticator, Session $session, ?string $redirectTo): RedirectResponse
    {
        $key = PanelRoutes::key($panel);

        // A new id and a new form token for the session of the visitor, so
        // whatever was planted before the login is worth nothing after it.
        $request->session()->regenerate();
        $request->session()->regenerateToken();
        $this->sessions->put($request, $key, $session);

        return $this->keptOnTheWay($request, $panel, new RedirectResponse($redirectTo ?? $this->afterLogin($key, $authenticator, $session)));
    }

    /** Where the authenticator says a login leads, always under the address of the panel. */
    private function afterLogin(string $key, Authenticator $authenticator, Session $session): string
    {
        return rtrim(rtrim($this->url->route("trama.{$key}.home"), '/').'/'.ltrim($authenticator->afterLoginPath($session), '/'), '/');
    }

    private function attemptsOfTheAddress(Request $request, string $key): string
    {
        return 'trama.login.'.sha1($key.'|'.$request->ip());
    }

    /**
     * Back to the login page, to try again. Where the person was going is kept for the next try.
     */
    private function back(Request $request, Panel $panel, string $email, string $error, ?string $redirectTo): RedirectResponse
    {
        // The email goes back to the page. The password never does.
        $request->session()->flashInput(['email' => $email]);
        $request->session()->flash('trama.login.error', $error);

        $login = $this->url->route('trama.'.PanelRoutes::key($panel).'.login');

        return $this->keptOnTheWay($request, $panel, new RedirectResponse($redirectTo === null ? $login : $login.'?'.SessionGuard::REDIRECT_TO.'='.rawurlencode($redirectTo)));
    }

    /**
     * A login ends in a redirect, and the login page draws no panel. For a
     * panel the debug plugin watches, the record of the request, with the call
     * of the login, waits for the first page that draws.
     */
    private function keptOnTheWay(Request $request, Panel $panel, RedirectResponse $redirect): RedirectResponse
    {
        $recording = Recording::of($request);

        if ($recording !== null && $this->debug->watches($panel)) {
            // No middleware is declared for the login: there are no steps, and the login sent the person on.
            $this->ledHere->keep($request, $panel, $recording->record([], new SentElsewhere(Recording::pathOf($redirect->getTargetUrl()))));
        }

        return $redirect;
    }

    /** An address of the login, carrying where the person was going when that is an address of the panel. */
    private function withRedirectTo(string $url, Request $request, Panel $panel): string
    {
        $redirectTo = $this->guard->redirectTo($request->query(SessionGuard::REDIRECT_TO), $panel);

        return $redirectTo === null ? $url : $url.'?'.SessionGuard::REDIRECT_TO.'='.rawurlencode($redirectTo);
    }

    /**
     * @return array{Panel, string, Authenticator}
     */
    private function panel(Request $request): array
    {
        $panelClass = $request->route('panelClass');

        if (! is_string($panelClass) || ! is_a($panelClass, Panel::class, true)) {
            throw new NotFoundHttpException;
        }

        $panel = $this->instantiator->make($panelClass);

        // The calls of a login are in the record of this request, with its trace id, and in the log.
        $authenticator = $this->authenticators->of($panel, $this->recordings->of($request, $panelClass))
            ?? throw new NotFoundHttpException;

        return [$panel, PanelRoutes::key($panel), $authenticator];
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function text(string $name, array $replace = []): string
    {
        $text = $this->translator->get("trama::auth.{$name}", $replace);

        return is_string($text) ? $text : '';
    }
}
