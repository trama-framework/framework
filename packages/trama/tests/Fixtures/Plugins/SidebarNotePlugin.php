<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Record\RequestRecord;
use Trama\Screen\Plugin\Plugin;
use Trama\Screen\Plugin\PluginView;

/**
 * A plugin of a project that draws at the foot of the sidebar, and writes
 * down each record it was handed there and at the foot of the page.
 */
final class SidebarNotePlugin extends Plugin
{
    public function sidebarFooter(RequestRecord $record): ?PluginView
    {
        config()->set('sidebar-footers', [...config('sidebar-footers', []), $record]);

        return new PluginView('acme::sidebar-note', new SidebarNoteViewData('First note, with '.count($record->apiCalls).' calls'));
    }

    public function footer(RequestRecord $record): ?PluginView
    {
        config()->set('page-footers', [...config('page-footers', []), $record]);

        return null;
    }
}
