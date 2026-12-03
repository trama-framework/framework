<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Screen\Panel\Panel;

/** A panel a person signs in to with a token. */
final class TokenPanel extends Panel
{
    public function path(): string
    {
        return '/token';
    }

    public function authenticator(): string
    {
        return TokenAuthenticator::class;
    }
}
