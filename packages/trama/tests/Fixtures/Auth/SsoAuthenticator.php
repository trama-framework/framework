<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Data\Api\ApiError;
use Trama\Data\Api\ApiException;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Screen\Auth\CallbackData;
use Trama\Screen\Auth\RedirectAuthenticator;

/**
 * A login made somewhere else. The other side is not called: the code "good"
 * is a person, and any other code is refused.
 */
final class SsoAuthenticator extends RedirectAuthenticator
{
    public function redirectTo(string $state, string $callbackUrl): string
    {
        return 'https://id.example.com/authorize?'.http_build_query(['state' => $state, 'redirect_uri' => $callbackUrl]);
    }

    public function loginFromCallback(CallbackData $callback): Session
    {
        if ($callback->string('code') !== 'good') {
            throw ApiException::ofStatus(401, new ApiError('The code was refused.'));
        }

        // No end is known for this token, and there is no exchange.
        return new Session('token-of-the-other-side', null, new User('7', 'Ana Souza', 'ana@example.com'), ['*']);
    }
}
