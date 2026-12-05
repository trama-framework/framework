<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Router;
use Trama\Instantiator;
use Trama\Record\ApiCall;
use Trama\Record\LogLine;
use Trama\Record\MiddlewareStep;
use Trama\Record\NotReached;
use Trama\Record\Passed;
use Trama\Record\Redirected;
use Trama\Record\Refused;
use Trama\Record\RequestRecord;
use Trama\Record\SentElsewhere;
use Trama\Record\Unknown;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;

/**
 * Turns the record of a request into what the views of the debug panel
 * write. Every text is made here: the views decide nothing.
 *
 * @internal
 */
final readonly class DebugEntries
{
    public function __construct(
        private Instantiator $instantiator,
        private Router $router,
        private UrlGenerator $url,
        private IconRenderer $icons,
    ) {}

    public function bar(RequestRecord $record): DebugBarViewData
    {
        return new DebugBarViewData(
            entry: $this->entry($record),
            galleryUrl: $this->galleryUrl($record),
            icon: $this->icons->render(Icon::BugAnt, IconSize::Small),
            openIcon: $this->icons->render(Icon::ChevronUp, IconSize::Small),
        );
    }

    public function entry(RequestRecord $record): DebugEntryViewData
    {
        $calls = count($record->apiCalls);

        $facts = [
            'Trace id' => $record->traceId,
            'Request' => "{$record->method} {$record->address}",
            'Panel' => $record->panelClass ?? 'None',
            'Page' => $record->pageClass ?? 'None',
        ];

        if ($record->block !== null) {
            $facts['Block'] = $record->block;
        }

        $facts['Time'] = $this->milliseconds($record->durationMs);
        $facts['Ended'] = $this->ending($record);
        $facts['Signed in'] = $record->signedIn === null
            ? 'Nobody'
            : "{$record->signedIn->user->name} <{$record->signedIn->user->email}>, id {$record->signedIn->user->id}";

        if ($record->signedIn !== null) {
            $facts['Scopes'] = $record->signedIn->scopes === [] ? 'None' : implode(', ', $record->signedIn->scopes);
            $facts['Token ends'] = $record->signedIn->expiresAt?->format('Y-m-d H:i:s T') ?? 'The API does not say';
        }

        return new DebugEntryViewData(
            title: $record->block === null
                ? "{$record->method} {$record->address}"
                : 'Update of '.$this->short($record->block),
            summary: $this->milliseconds($record->durationMs).', '.$calls.($calls === 1 ? ' API call' : ' API calls'),
            facts: $facts,
            tables: [
                new DebugTableViewData(
                    'Middleware',
                    ['Middleware', 'Declared in', 'Answer'],
                    array_map($this->middleware(...), $record->middleware),
                    'None was declared for this page.',
                ),
                new DebugTableViewData(
                    'API calls',
                    ['Source', 'Method', 'Path', 'Status', 'Time', 'Tries', 'Problem', 'Span'],
                    array_map($this->apiCall(...), $record->apiCalls),
                    'No call was made.',
                ),
                new DebugTableViewData(
                    'Log',
                    ['Level', 'Event', 'Fields'],
                    array_map($this->logLine(...), $record->logs),
                    'Nothing was written.',
                ),
            ],
            ledHere: array_map($this->entry(...), $record->ledHere),
        );
    }

    private function middleware(MiddlewareStep $step): DebugRowViewData
    {
        return new DebugRowViewData(
            [
                $step->name,
                $step->declaredIn->value,
                match (true) {
                    $step->answer instanceof Passed => 'Passed',
                    $step->answer instanceof Redirected => 'Redirected to '.$step->answer->to,
                    $step->answer instanceof Refused => 'Refused with '.$step->answer->status,
                    $step->answer instanceof NotReached => 'Not reached',
                    default => 'Unknown: it ran next to another one, and one of the two answered',
                },
            ],
            match (true) {
                $step->answer instanceof Passed => 'good',
                $step->answer instanceof Redirected, $step->answer instanceof Refused => 'bad',
                default => 'muted',
            },
        );
    }

    private function apiCall(ApiCall $call): DebugRowViewData
    {
        return new DebugRowViewData(
            [
                $this->short($call->source),
                $call->method,
                $call->path,
                $call->status === 0 ? 'No answer' : (string) $call->status,
                $this->milliseconds($call->durationMs),
                (string) $call->tries,
                $call->problem ?? '',
                implode(' ', $call->spanIds),
            ],
            $call->status >= 200 && $call->status < 300 ? ($call->tries > 1 ? 'muted' : 'good') : 'bad',
        );
    }

    private function logLine(LogLine $line): DebugRowViewData
    {
        $fields = [];

        foreach ($line->fields as $name => $value) {
            $fields[] = $name.'='.match (true) {
                $value === null => 'null',
                is_bool($value) => $value ? 'true' : 'false',
                default => (string) $value,
            };
        }

        return new DebugRowViewData(
            [$line->level, $line->event, implode(' ', $fields)],
            in_array($line->level, ['warning', 'error'], true) ? 'bad' : '',
        );
    }

    /**
     * How the request ended, in words: drawn, or sent to a path, and by whom.
     * A middleware that sent the person away says so in its step. When every
     * step passed, the address the request was for tells which screen did it.
     */
    private function ending(RequestRecord $record): string
    {
        if (! $record->end instanceof SentElsewhere) {
            return 'Drawn';
        }

        foreach ($record->middleware as $step) {
            if ($step->answer instanceof Redirected) {
                return "Sent to {$record->end->to} by the middleware {$this->short($step->name)}";
            }

            if ($step->answer instanceof Unknown) {
                return "Sent to {$record->end->to} by one of two middleware the router ran together";
            }
        }

        return "Sent to {$record->end->to} by {$this->screen($record)}";
    }

    /** The screen a request was for, in words, when it was not a middleware that answered it. */
    private function screen(RequestRecord $record): string
    {
        if ($record->block !== null) {
            return 'the block';
        }

        if ($record->pageClass !== null) {
            return 'the page';
        }

        $panelPath = $record->panelClass !== null && is_subclass_of($record->panelClass, Panel::class)
            ? trim($this->instantiator->make($record->panelClass)->path(), '/')
            : '';

        $under = trim(substr(trim($record->address, '/'), strlen($panelPath)), '/');

        return match (true) {
            $under === 'login' => 'the login',
            $under === 'login/callback' => 'the return of a login made elsewhere',
            str_starts_with($under, '_trama/gallery') => 'the gallery',
            default => 'the panel',
        };
    }

    /** The address of the gallery of the panel of the record, when it has one: its route exists in debug mode. */
    private function galleryUrl(RequestRecord $record): ?string
    {
        if ($record->panelClass === null || ! is_subclass_of($record->panelClass, Panel::class)) {
            return null;
        }

        $route = 'trama.'.PanelRoutes::key($this->instantiator->make($record->panelClass)).'.gallery';

        return $this->router->has($route) ? $this->url->route($route) : null;
    }

    private function milliseconds(float $milliseconds): string
    {
        return number_format($milliseconds, 1).' ms';
    }

    /** The name of a class without its namespace. */
    private function short(string $class): string
    {
        $cut = strrchr($class, '\\');

        return $cut === false ? $class : substr($cut, 1);
    }
}
