<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Data\Session;
use Trama\Data\User;
use Trama\Screen\Auth\CallbackData;
use Trama\Screen\Auth\RedirectAuthenticator;

/**
 * A login made somewhere else whose API takes the code in the query of its
 * address: the one place where a call of an authenticator carries a secret
 * in a query.
 */
final class QueryAuthenticator extends RedirectAuthenticator
{
    public function redirectTo(string $state, string $callbackUrl): string
    {
        return 'https://id.example.com/authorize?'.http_build_query(['state' => $state, 'redirect_uri' => $callbackUrl]);
    }

    public function loginFromCallback(CallbackData $callback): Session
    {
        $code = $callback->string('code');

        $this->api()->acceptJson()->get('/auth/me', ['access_token' => $code]);

        return new Session($code, null, new User('1', 'Ana Souza', 'ana@example.com'), ['*']);
    }
}
