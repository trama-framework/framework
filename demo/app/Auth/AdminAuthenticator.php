<?php

declare(strict_types=1);

namespace App\Auth;

use Trama\Screen\Auth\FormAuthenticator;

final class AdminAuthenticator extends FormAuthenticator
{
    protected function path(): string
    {
        return '/auth';
    }
}
