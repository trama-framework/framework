<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Screen\Panel\Panel;

/** The shop with the debug plugin named, registered outside debug mode, where the plugin has to cost nothing. */
final class SilentShopPanel extends Panel
{
    use ShopWithTheDebugPlugin;

    public function path(): string
    {
        return '/silent-shop';
    }
}
