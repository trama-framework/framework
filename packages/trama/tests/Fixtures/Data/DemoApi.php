<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use DateTimeImmutable;
use Illuminate\Support\Facades\Http;
use Trama\Data\Session;
use Trama\Data\User;

/**
 * The demo API that runs next to the tests (trama-framework/demo-api), for the
 * tests that talk to a real API. Its people and their password are public.
 */
final class DemoApi
{
    public const string EVERYTHING = 'ana@example.com';

    public const string READ_ONLY = 'rui@example.com';

    private const string PASSWORD = 'trama-demo';

    public static function url(): string
    {
        return (string) getenv('TRAMA_API_URL');
    }

    /** Every record back to the starting data, every session ended. */
    public static function reset(): void
    {
        Http::post(self::url().'/_demo/reset')->throw();
    }

    public static function signIn(string $email): Session
    {
        $session = Http::post(self::url().'/auth/login', ['email' => $email, 'password' => self::PASSWORD])->throw();

        return new Session(
            token: $session->json('token'),
            expiresAt: new DateTimeImmutable($session->json('expires_at')),
            user: new User($session->json('user.id'), $session->json('user.name'), $session->json('user.email')),
            scopes: $session->json('scopes'),
        );
    }
}
