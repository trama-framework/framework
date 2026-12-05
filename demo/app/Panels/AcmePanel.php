<?php

declare(strict_types=1);

namespace App\Panels;

use App\Themes\AcmeTheme;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Page\WelcomePage;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;

/**
 * A second panel in the same application, with a look of its own.
 */
final class AcmePanel extends Panel
{
    public function path(): string
    {
        return '/acme';
    }

    public function name(): string
    {
        return 'Acme';
    }

    public function theme(): string
    {
        return AcmeTheme::class;
    }

    public function plugins(): array
    {
        return [
            DebugPlugin::class,
        ];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', WelcomePage::class),
        ];
    }
}
