<?php

declare(strict_types=1);

namespace App\Plugins;

use Trama\Record\RequestRecord;
use Trama\Screen\Plugin\Plugin;
use Trama\Screen\Plugin\PluginView;

/**
 * At the foot of the sidebar, the support code of the request: the person
 * reads it out to support, and support finds the request in the logs by it.
 *
 * It draws in every environment. It shows the code and nothing else: who is
 * signed in, and anything of the session, stays out of the page.
 */
final class SupportCodePlugin extends Plugin
{
    public function sidebarFooter(RequestRecord $record): ?PluginView
    {
        return new PluginView('plugins.support-code', new SupportCodeViewData($record->traceId));
    }
}
