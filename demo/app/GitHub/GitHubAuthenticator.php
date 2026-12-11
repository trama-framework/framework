<?php

declare(strict_types=1);

namespace App\GitHub;

use SensitiveParameter;
use Trama\Data\Api\ApiError;
use Trama\Data\Api\ApiException;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Screen\Auth\CallbackData;
use Trama\Screen\Auth\RedirectAuthenticator;

/**
 * Signs a person in on GitHub, with the web flow of an OAuth App: the person
 * leaves for GitHub, allows the application there, and comes back with a
 * code, which is exchanged for a token. There is no password here, the token
 * has no end, and there is nothing to exchange it for later.
 *
 * The OAuth App is of whoever runs this application: its id and its secret
 * are GITHUB_CLIENT_ID and GITHUB_CLIENT_SECRET, in the environment. Without
 * them the login page says what to set, and nobody is sent anywhere.
 */
final class GitHubAuthenticator extends RedirectAuthenticator
{
    /** Full access: private repositories, and the organisations the person belongs to. */
    private const string SCOPE = 'repo read:org';

    public function loginView(): string
    {
        return $this->isConfigured() ? parent::loginView() : 'github.login-not-configured';
    }

    public function redirectTo(string $state, string $callbackUrl): string
    {
        // With no OAuth App there is nowhere to go: back to the login page, which says what is missing.
        if (! $this->isConfigured()) {
            return (string) preg_replace('#/callback$#', '', $callbackUrl);
        }

        return 'https://github.com/login/oauth/authorize?'.http_build_query([
            'client_id' => $this->environment->string('GITHUB_CLIENT_ID'),
            'redirect_uri' => $callbackUrl,
            'scope' => self::SCOPE,
            'state' => $state,
        ]);
    }

    public function loginFromCallback(CallbackData $callback): Session
    {
        $code = $callback->string('code');

        if ($code === '' || ! $this->isConfigured()) {
            throw new ApiException(0, new ApiError('GitHub sent nobody back signed in. Try again, and allow the access it asks for.'));
        }

        $answer = $this->api()->acceptJson()->asForm()->post('https://github.com/login/oauth/access_token', [
            'client_id' => $this->environment->string('GITHUB_CLIENT_ID'),
            'client_secret' => $this->environment->string('GITHUB_CLIENT_SECRET'),
            'code' => $code,
            'redirect_uri' => $callback->callbackUrl,
        ]);

        $token = $answer->json('access_token');

        // A code that is wrong or too old is answered with an "error", and with no token.
        if (! is_string($token) || $token === '') {
            throw new ApiException($answer->successful() ? 0 : $answer->status(), new ApiError('GitHub did not accept the return of this login. Try again.'));
        }

        $scope = $answer->json('scope');

        return $this->sessionOf($token, is_string($scope) ? $scope : '');
    }

    /** The calls of this authenticator go to the API of GitHub. The exchange of the code is on another host, and is written whole. */
    protected function baseUrl(): string
    {
        return 'https://api.github.com';
    }

    /** Asks GitHub who the token belongs to. A person may have no public name and no public email. */
    private function sessionOf(#[SensitiveParameter] string $token, string $scope): Session
    {
        $answer = $this->api()
            ->withToken($token)
            ->withHeaders(['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2026-03-10'])
            ->get('/user');

        $id = $answer->json('id');
        $login = $answer->json('login');

        if (! $answer->successful() || ! is_int($id) || ! is_string($login) || $login === '') {
            throw new ApiException($answer->successful() ? 0 : $answer->status(), new ApiError('GitHub did not say who signed in. Try again.'));
        }

        $name = $answer->json('name');
        $email = $answer->json('email');

        return new Session(
            token: $token,
            expiresAt: null,
            // The login is the username: the search of GitHub and the events of a person are asked by it.
            user: new User((string) $id, is_string($name) && $name !== '' ? $name : $login, is_string($email) && $email !== '' ? $email : null, username: $login),
            scopes: array_values(array_filter(array_map(trim(...), explode(',', $scope)), static fn (string $one): bool => $one !== '')),
        );
    }

    private function isConfigured(): bool
    {
        return $this->environment->nullableString('GITHUB_CLIENT_ID') !== null
            && $this->environment->nullableString('GITHUB_CLIENT_SECRET') !== null;
    }
}
