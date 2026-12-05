<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use App\Plugins\SupportCodePlugin;
use Trama\Screen\Panel\Panel;

/** The shop with the plugin of the support code of the demo named, and nothing else: to measure what it costs. */
final class SupportedShopPanel extends Panel
{
    use ShopWithTheDebugPlugin;

    public function path(): string
    {
        return '/supported-shop';
    }

    public function plugins(): array
    {
        return [
            SupportCodePlugin::class,
        ];
    }
}
