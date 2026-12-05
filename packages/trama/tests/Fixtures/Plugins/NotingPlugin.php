<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Record\RequestRecord;
use Trama\Screen\Plugin\Plugin;
use Trama\Screen\Plugin\PluginView;

/** A plugin that only writes down each record it was handed, and draws nothing. */
final class NotingPlugin extends Plugin
{
    public function footer(RequestRecord $record): ?PluginView
    {
        config()->set('footers', [...config('footers', []), $record]);

        return null;
    }
}
