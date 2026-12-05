<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Data\Api\ApiError;
use Trama\Data\Api\ApiException;
use Trama\Data\Payload;
use Trama\Data\PayloadException;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Screen\Auth\CallbackData;
use Trama\Screen\Auth\RedirectAuthenticator;

/**
 * A login made somewhere else, which comes back with a code, and a code is
 * exchanged for a session with a real call to the demo API, through api().
 *
 * The other side of this test is played by the demo API: the code "good"
 * stands for its person Ana, signed in with her email and password, and any
 * other code is taken as a token of that API, which says who it belongs to.
 */
final class SsoAuthenticator extends RedirectAuthenticator
{
    public function redirectTo(string $state, string $callbackUrl): string
    {
        return 'https://id.example.com/authorize?'.http_build_query(['state' => $state, 'redirect_uri' => $callbackUrl]);
    }

    public function loginFromCallback(CallbackData $callback): Session
    {
        $code = $callback->string('code');

        $response = $code === 'good'
            ? $this->api()->acceptJson()->post('/auth/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])
            : $this->api()->acceptJson()->withToken($code)->get('/auth/me');

        $answer = $response->json();

        // What the API wrote is in the record of the request. The person is told the code was refused.
        if (! $response->successful() || ! is_array($answer)) {
            throw ApiException::ofStatus($response->status(), new ApiError('The code was refused.'));
        }

        try {
            $payload = new Payload($answer);
            $user = $payload->nested('user');

            // No end is known for this token here, and there is no exchange.
            return new Session(
                $code === 'good' ? $payload->string('token') : $code,
                null,
                new User($user->string('id'), $user->string('name'), $user->string('email')),
                ['*'],
            );
        } catch (PayloadException) {
            throw new ApiException(0, new ApiError('The API answered something that is not a session.'));
        }
    }
}
