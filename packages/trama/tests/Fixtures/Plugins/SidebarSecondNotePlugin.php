<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Record\RequestRecord;
use Trama\Screen\Plugin\Plugin;
use Trama\Screen\Plugin\PluginView;

/** One more plugin that draws at the foot of the sidebar, to see the order. */
final class SidebarSecondNotePlugin extends Plugin
{
    public function sidebarFooter(RequestRecord $record): ?PluginView
    {
        return new PluginView('acme::sidebar-note', new SidebarNoteViewData('Second note'));
    }
}
