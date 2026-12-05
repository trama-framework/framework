<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

use Trama\Record\RequestRecord;
use Trama\Screen\Plugin\Plugin;
use Trama\Screen\Plugin\PluginView;

/**
 * The debug panel: a bar at the foot of every page of a panel that shows what
 * happened in the request, and in each update of a block. A panel has it by
 * naming it in plugins().
 *
 * It draws only in debug mode, whatever the panel says, and the environment
 * variable TRAMA_DEBUG_PANEL=false turns it off there too. It only reads the
 * record of the request: it intercepts nothing, writes nothing to disk and
 * makes no request of its own.
 */
final class DebugPlugin extends Plugin
{
    /**
     * @internal It is built by Trama, as any plugin.
     */
    public function __construct(
        private readonly DebugSwitch $switch,
        private readonly DebugEntries $entries,
    ) {}

    /**
     * The bar, for the opening of a page, or one more entry in it, for the
     * update of a block. Nothing outside debug mode.
     */
    public function footer(RequestRecord $record): ?PluginView
    {
        if (! $this->switch->on()) {
            return null;
        }

        return $record->block === null
            ? new PluginView('trama::debug.bar', $this->entries->bar($record))
            : new PluginView('trama::debug.update', $this->entries->entry($record));
    }
}
