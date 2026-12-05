<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Screen\Panel\Panel;

/** The shop with the debug plugin named, registered in debug mode, where the plugin draws. */
final class DebugShopPanel extends Panel
{
    use ShopWithTheDebugPlugin;

    public function path(): string
    {
        return '/debug-shop';
    }
}
