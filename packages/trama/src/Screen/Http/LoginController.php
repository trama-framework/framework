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
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Auth\CallbackData;
use Trama\Screen\Auth\Credentials;
use Trama\Screen\Auth\FormAuthenticator;
use Trama\Screen\Auth\LoginViewData;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Auth\RedirectAuthenticator;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Panel\PanelShell;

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
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        [$panel, $key, $authenticator] = $this->panel($request);

        $session = $this->sessions->of($request, $key);

        if ($session !== null && ($session->expiresAt === null || $session->expiresAt > Authenticator::now())) {
            return new RedirectResponse($this->url->route("trama.{$key}.home"));
        }

        $email = $request->session()->getOldInput('email');
        $error = $request->session()->get('trama.login.error');

        /** @var view-string $view The analyser does not see the views of a package or of a project. */
        $view = $authenticator->loginView();

        return $this->view->make($view, ['data' => new LoginViewData(
            action: $this->url->route($authenticator instanceof RedirectAuthenticator ? "trama.{$key}.login.leave" : "trama.{$key}.login.send"),
            email: is_string($email) ? $email : '',
            error: is_string($error) ? $error : null,
            shell: $this->shell->data($panel, $this->text('heading')),
        )]);
    }

    public function send(Request $request): RedirectResponse
    {
        [, $key, $authenticator] = $this->panel($request);

        if (! $authenticator instanceof FormAuthenticator) {
            throw new NotFoundHttpException;
        }

        $email = $request->input('email');
        $password = $request->input('password');
        $email = is_string($email) ? trim($email) : '';
        $password = is_string($password) ? $password : '';

        foreach ($authenticator->requiredFields() as $field) {
            $value = $request->input($field);

            if (! is_string($value) || trim($value) === '') {
                return $this->back($request, $key, $email, $this->text($authenticator->requiredFields() === ['email', 'password'] ? 'required' : 'required_fields'));
            }
        }

        $attempts = 'trama.login.'.sha1($key.'|'.mb_strtolower($email).'|'.$request->ip());
        $attemptsOfTheAddress = $this->attemptsOfTheAddress($request, $key);

        foreach ([[$attempts, self::ATTEMPTS], [$attemptsOfTheAddress, self::ATTEMPTS_OF_AN_ADDRESS]] as [$counter, $limit]) {
            if ($this->limiter->tooManyAttempts($counter, $limit)) {
                return $this->back($request, $key, $email, $this->text('too_many', ['seconds' => (string) $this->limiter->availableIn($counter)]));
            }
        }

        // Every attempt counts, and it counts before the API is asked: attempts
        // sent together cannot all slip past the limit, and it does not depend
        // on the status an API answers a wrong password with.
        $this->limiter->hit($attempts, self::PAUSE_IN_SECONDS);
        $this->limiter->hit($attemptsOfTheAddress, self::PAUSE_IN_SECONDS);

        try {
            $session = $authenticator->login(new Credentials($email, $password, $request->except(['_token'])));
        } catch (ApiException $exception) {
            return $this->back($request, $key, $email, $exception->getMessage());
        }

        $this->limiter->clear($attempts);

        return $this->signedIn($request, $key, $session);
    }

    /** Sends the person to sign in somewhere else, with a state that has to come back the same. */
    public function leave(Request $request): RedirectResponse
    {
        [, $key, $authenticator] = $this->panel($request);

        if (! $authenticator instanceof RedirectAuthenticator) {
            throw new NotFoundHttpException;
        }

        $state = Str::random(40);

        $request->session()->put("trama.login.state.{$key}", $state);

        return new RedirectResponse($authenticator->redirectTo($state, $this->url->route("trama.{$key}.login.callback")));
    }

    /** The person came back from signing in somewhere else. */
    public function callback(Request $request): RedirectResponse
    {
        [, $key, $authenticator] = $this->panel($request);

        if (! $authenticator instanceof RedirectAuthenticator) {
            throw new NotFoundHttpException;
        }

        // The state is good for one return. Without it, anybody could finish
        // a login in the browser of a person with an answer of their own.
        $sent = $request->session()->pull("trama.login.state.{$key}");
        $back = $request->query('state');

        if (! is_string($sent) || ! is_string($back) || ! hash_equals($sent, $back)) {
            return $this->back($request, $key, '', $this->text('unconfirmed'));
        }

        $attemptsOfTheAddress = $this->attemptsOfTheAddress($request, $key);

        if ($this->limiter->tooManyAttempts($attemptsOfTheAddress, self::ATTEMPTS_OF_AN_ADDRESS)) {
            return $this->back($request, $key, '', $this->text('too_many', ['seconds' => (string) $this->limiter->availableIn($attemptsOfTheAddress)]));
        }

        $this->limiter->hit($attemptsOfTheAddress, self::PAUSE_IN_SECONDS);

        try {
            $session = $authenticator->loginFromCallback(new CallbackData($request->query(), $this->url->route("trama.{$key}.login.callback")));
        } catch (ApiException $exception) {
            return $this->back($request, $key, '', $exception->getMessage());
        }

        return $this->signedIn($request, $key, $session);
    }

    private function signedIn(Request $request, string $key, Session $session): RedirectResponse
    {
        // A new id and a new form token for the session of the visitor, so
        // whatever was planted before the login is worth nothing after it.
        $request->session()->regenerate();
        $request->session()->regenerateToken();
        $this->sessions->put($request, $key, $session);

        $intended = $request->session()->pull("trama.intended.{$key}");

        return new RedirectResponse(
            is_string($intended) && str_starts_with($intended, '/') && ! str_starts_with($intended, '//') && ! str_contains($intended, '\\')
                ? $intended
                : $this->url->route("trama.{$key}.home"),
        );
    }

    private function attemptsOfTheAddress(Request $request, string $key): string
    {
        return 'trama.login.'.sha1($key.'|'.$request->ip());
    }

    private function back(Request $request, string $key, string $email, string $error): RedirectResponse
    {
        // The email goes back to the page. The password never does.
        $request->session()->flashInput(['email' => $email]);
        $request->session()->flash('trama.login.error', $error);

        return new RedirectResponse($this->url->route("trama.{$key}.login"));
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
        $authenticator = $panel->authenticator();

        if ($authenticator === null) {
            throw new NotFoundHttpException;
        }

        return [$panel, PanelRoutes::key($panel), $this->instantiator->make($authenticator)];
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
