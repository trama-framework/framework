<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Record\RequestRecord;
use Trama\Screen\Plugin\Plugin;
use Trama\Screen\Plugin\PluginView;

/**
 * A plugin of a project: at the foot of every page it writes the code of the
 * request, for a person to quote to support. It shows nothing for the update
 * of a block.
 */
final class SupportCodePlugin extends Plugin
{
    public function footer(RequestRecord $record): ?PluginView
    {
        if ($record->block !== null) {
            return null;
        }

        return new PluginView('acme::support-code', new SupportCodeViewData(
            code: $record->traceId,
            person: $record->signedIn?->user->name,
        ));
    }
}
