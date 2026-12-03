<?php

declare(strict_types=1);

namespace App\Panels;

use App\Auth\AdminAuthenticator;
use App\Themes\DemoTheme;
use Trama\Screen\Panel\Panel;

final class AdminPanel extends Panel
{
    public function path(): string
    {
        return '/admin';
    }

    public function name(): string
    {
        return 'Trama Demo';
    }

    public function theme(): string
    {
        return DemoTheme::class;
    }

    public function authenticator(): string
    {
        return AdminAuthenticator::class;
    }
}
