<?php

declare(strict_types=1);

namespace App\Plugins;

use Trama\Record\RequestRecord;
use Trama\Screen\Plugin\Plugin;
use Trama\Screen\Plugin\PluginView;

/**
 * At the foot of every page, the support code of the request: the person
 * reads it out to support, and support finds the request in the logs by it.
 *
 * It draws in every environment. It shows the code and nothing else: who is
 * signed in, and anything of the session, stays out of the page.
 */
final class SupportCodePlugin extends Plugin
{
    public function footer(RequestRecord $record): ?PluginView
    {
        // A page has one code. The update of a block adds nothing to it.
        if ($record->block !== null) {
            return null;
        }

        return new PluginView('plugins.support-code', new SupportCodeViewData($record->traceId));
    }
}
