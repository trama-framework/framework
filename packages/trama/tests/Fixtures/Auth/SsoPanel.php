<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Screen\Panel\Panel;

/** A panel whose login is made somewhere else. */
final class SsoPanel extends Panel
{
    public function path(): string
    {
        return '/sso';
    }

    public function authenticator(): string
    {
        return SsoAuthenticator::class;
    }
}
