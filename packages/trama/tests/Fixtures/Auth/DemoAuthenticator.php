<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Screen\Auth\FormAuthenticator;

final class DemoAuthenticator extends FormAuthenticator
{
    protected function path(): string
    {
        return '/auth';
    }
}
