<?php

declare(strict_types=1);

namespace App\Auth;

use Trama\Screen\Auth\Authenticator;

final class AdminAuthenticator extends Authenticator
{
    protected function path(): string
    {
        return '/auth';
    }
}
