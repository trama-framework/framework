<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Screen\Auth\Authenticator;

final class DemoAuthenticator extends Authenticator
{
    protected function path(): string
    {
        return '/auth';
    }
}
