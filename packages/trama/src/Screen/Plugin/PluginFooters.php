<?php

declare(strict_types=1);

namespace Trama\Screen\Plugin;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Trama\Instantiator;
use Trama\Record\Recording;
use Trama\Record\RequestRecord;
use Trama\Screen\Debug\DebugSwitch;
use Trama\Screen\Http\MiddlewareTrail;
use Trama\Screen\Http\Progress;
use Trama\Screen\Panel\Panel;

/**
 * Asks the plugins of a panel what they show at the foot of the page, for
 * one request: the opening of a page, or the update of one block.
 *
 * @internal
 */
final readonly class PluginFooters
{
    /** The name of the browser event that carries what a plugin drew for the update of a block. */
    public const string EVENT = 'trama-plugin-footer';

    public function __construct(
        private Instantiator $instantiator,
        private Factory $view,
        private MiddlewareTrail $trail,
        private LedHere $ledHere,
        private DebugSwitch $debug,
    ) {}

    /**
     * The foot of a page that opens, or null when the panel names no plugin
     * or nothing was recorded for the request. Nothing is asked of a plugin
     * here: that happens when the shell draws its foot.
     */
    public function ofPage(Request $request, Panel $panel): ?Htmlable
    {
        $plugins = $panel->plugins();
        $recording = Recording::of($request);
        $progress = Progress::of($request);
        $route = $request->route();

        if ($plugins === [] || $recording === null || $progress === null || ! $route instanceof Route) {
            return null;
        }

        return new PendingFooters(function () use ($request, $panel, $plugins, $recording, $progress, $route): string {
            // The redirects that led here waited in the session. They are shown once, and forgotten.
            if ($this->debug->watches($panel)) {
                $recording->wasLedHereBy($this->ledHere->take($request, $panel));
            }

            $record = $recording->record($this->trail->ofRoute($route, $progress, null));
            $html = '';

            foreach ($plugins as $position => $plugin) {
                // The place of a plugin is always drawn: what it shows for a block update goes there.
                $html .= '<div data-trama-plugin-footer="'.$position.'">'.$this->drawn($plugin, $record).'</div>';
            }

            return $html;
        });
    }

    /**
     * What each plugin shows for the update of one block, by its position in plugins().
     *
     * @return array<int, string>
     */
    public function ofBlock(Panel $panel, RequestRecord $record): array
    {
        $drawn = [];

        foreach ($panel->plugins() as $position => $plugin) {
            $html = $this->drawn($plugin, $record);

            if ($html !== '') {
                $drawn[$position] = $html;
            }
        }

        return $drawn;
    }

    /**
     * @param  class-string<Plugin>  $plugin
     */
    private function drawn(string $plugin, RequestRecord $record): string
    {
        $footer = $this->instantiator->make($plugin)->footer($record);

        if ($footer === null) {
            return '';
        }

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = $footer->view;

        return trim($this->view->make($view, ['data' => $footer->data])->render());
    }
}
