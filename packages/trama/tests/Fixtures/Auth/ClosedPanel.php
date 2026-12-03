<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Screen\Panel\Panel;

/** A panel that has a login. */
final class ClosedPanel extends Panel
{
    public function path(): string
    {
        return '/closed';
    }

    public function name(): string
    {
        return 'Loom';
    }

    public function authenticator(): string
    {
        return DemoAuthenticator::class;
    }
}
