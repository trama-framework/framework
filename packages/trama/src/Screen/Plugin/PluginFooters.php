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

    /** The name, among the attributes of a request, of the record of the page it opens, once it was read. */
    private const string RECORD = 'trama.page-record';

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
            $record = $this->recordOfThePage($request, $panel, $recording, $progress, $route);
            $html = '';

            foreach ($plugins as $position => $plugin) {
                // The place of a plugin is always drawn: what it shows for a block update goes there.
                $html .= '<div data-trama-plugin-footer="'.$position.'">'.$this->drawn($this->instantiator->make($plugin)->footer($record)).'</div>';
            }

            return $html;
        });
    }

    /**
     * The foot of the sidebar of a page that opens, or null when the panel
     * names no plugin or nothing was recorded for the request. As for the
     * foot of the page, nothing is asked of a plugin here: that happens when
     * the shell draws its sidebar, which it does after the page and its
     * blocks did their work. A screen that draws no sidebar never asks.
     *
     * What it draws is nothing at all when no plugin shows anything there.
     */
    public function ofSidebar(Request $request, Panel $panel): ?Htmlable
    {
        $plugins = $panel->plugins();
        $recording = Recording::of($request);
        $progress = Progress::of($request);
        $route = $request->route();

        if ($plugins === [] || $recording === null || $progress === null || ! $route instanceof Route) {
            return null;
        }

        return new PendingFooters(function () use ($request, $panel, $plugins, $recording, $progress, $route): string {
            $record = $this->recordOfThePage($request, $panel, $recording, $progress, $route);
            $html = '';

            foreach ($plugins as $plugin) {
                $drawn = $this->drawn($this->instantiator->make($plugin)->sidebarFooter($record));

                if ($drawn !== '') {
                    $html .= '<div class="trama-sidebar-footer-item">'.$drawn.'</div>';
                }
            }

            return $html;
        });
    }

    /**
     * The record of the page that opens, read once and kept with its
     * request: the foot of the sidebar and the foot of the page are handed
     * the same one, whichever the shell draws first.
     */
    private function recordOfThePage(Request $request, Panel $panel, Recording $recording, Progress $progress, Route $route): RequestRecord
    {
        $record = $request->attributes->get(self::RECORD);

        if ($record instanceof RequestRecord) {
            return $record;
        }

        // The redirects that led here waited in the session. They are shown once, and forgotten.
        if ($this->debug->watches($panel)) {
            $recording->wasLedHereBy($this->ledHere->take($request, $panel));
        }

        $record = $recording->record($this->trail->ofRoute($route, $progress, null));
        $request->attributes->set(self::RECORD, $record);

        return $record;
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
            $html = $this->drawn($this->instantiator->make($plugin)->footer($record));

            if ($html !== '') {
                $drawn[$position] = $html;
            }
        }

        return $drawn;
    }

    /** What a plugin answered, drawn, or nothing when it answered nothing. */
    private function drawn(?PluginView $footer): string
    {
        if ($footer === null) {
            return '';
        }

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = $footer->view;

        return trim($this->view->make($view, ['data' => $footer->data])->render());
    }
}
