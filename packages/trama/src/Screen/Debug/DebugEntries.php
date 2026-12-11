<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Router;
use Trama\Data\CursorPagination;
use Trama\Data\Pagination;
use Trama\Data\User;
use Trama\Instantiator;
use Trama\Record\ApiAnswer;
use Trama\Record\ApiCall;
use Trama\Record\BlockCall;
use Trama\Record\BlockRun;
use Trama\Record\ListAnswer;
use Trama\Record\LogLine;
use Trama\Record\MiddlewareStep;
use Trama\Record\NotReached;
use Trama\Record\Passed;
use Trama\Record\RecordAnswer;
use Trama\Record\Redirected;
use Trama\Record\Refused;
use Trama\Record\RequestRecord;
use Trama\Record\SentElsewhere;
use Trama\Record\SessionEnd;
use Trama\Record\TramaMethodCall;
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
    /** How many updates of blocks the page keeps. Older ones leave it, and the panel says how many left. */
    private const int KEPT_UPDATES = 50;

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
            keptUpdates: self::KEPT_UPDATES,
            foldIcon: $this->icons->render(Icon::ArrowsPointingIn, IconSize::Small),
            unfoldIcon: $this->icons->render(Icon::ArrowsPointingOut, IconSize::Small),
            closeIcon: $this->icons->render(Icon::XMark, IconSize::Small),
        );
    }

    public function entry(RequestRecord $record): DebugEntryViewData
    {
        $calls = count($record->apiCalls);

        $request = "{$record->method} {$record->address}".($record->query === '' ? '' : '?'.$record->query);
        $asked = $record->asked === null ? null : $this->asked($record->asked);

        $problems = $this->problems($record);

        $facts = [
            'Trace id' => $record->traceId,
            'Request' => $request,
            'Panel' => $record->panelClass ?? 'None',
            'Page' => $record->pageClass ?? 'None',
        ];

        if ($record->block !== null) {
            $facts['Block'] = $record->block;
        }

        if ($asked !== null) {
            $facts['Asked'] = $asked;
        }

        $facts['Time'] = $this->milliseconds($record->durationMs);
        $facts['Ended'] = $this->ending($record);
        $facts['Signed in'] = ($record->signedIn === null
            ? 'Nobody'
            : "{$record->signedIn->user->name} <{$this->handleOf($record->signedIn->user)}>, id {$record->signedIn->user->id}")
            // Who is signed in and that a session ended are two facts, and both can be true of one request.
            .($record->sessionEnded === null ? '' : '. '.$this->sessionEnd($record->sessionEnded));

        if ($record->signedIn !== null) {
            $facts['Scopes'] = $record->signedIn->scopes === [] ? 'None' : implode(', ', $record->signedIn->scopes);
            $facts['Token ends'] = $record->signedIn->expiresAt?->format('Y-m-d H:i:s T') ?? 'The API does not say';
        }

        return new DebugEntryViewData(
            title: $record->block === null
                ? $request
                : 'Update of '.$this->short($record->block).($asked === null ? '' : ': '.$asked),
            summary: $this->milliseconds($record->durationMs).', '.$calls.($calls === 1 ? ' API call' : ' API calls'),
            facts: $facts,
            tables: [
                ...$this->headers($record),
                ...$this->blocks($record),
                new DebugTableViewData(
                    'Middleware',
                    ['Middleware', 'Declared in', 'Answer'],
                    array_map($this->middleware(...), $record->middleware),
                    'None was declared for this page.',
                ),
                new DebugTableViewData(
                    'API calls',
                    ['Source', 'Method', 'Path', 'Status', 'Time', 'Tries', 'Problem', 'Span', 'Answer', 'Headers'],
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
            // The newest first: the list of the panel reads from what happened last.
            ledHere: array_reverse(array_map($this->entry(...), $record->ledHere)),
            open: $this->hasAProblem($record),
            problem: implode('. ', $problems),
            problemIcon: $problems === [] ? null : $this->icons->render(Icon::ExclamationTriangle, IconSize::Small),
        );
    }

    /**
     * What went wrong in the request, in words, or nothing. This is the one
     * place that says what a problem is:
     *
     * - a session that ended: the token expired, could not be renewed, or
     *   was refused by the API;
     * - a call to an API that failed: no answer, or any status that is not a
     *   success;
     * - a middleware that refused;
     * - a middleware whose answer cannot be told from the one of another,
     *   when the request did not end sent elsewhere: then one of them refused.
     *
     * A redirect is not a problem by itself: the request that was sent to the
     * login has none, unless a call in it failed. An entry with a problem is
     * born unfolded and carries a mark on its title. Every other one is born
     * folded.
     *
     * @return list<string>
     */
    private function problems(RequestRecord $record): array
    {
        $problems = [];

        if ($record->sessionEnded !== null) {
            $problems[] = $this->sessionEnd($record->sessionEnded);
        }

        foreach ($record->apiCalls as $call) {
            if ($call->status < 200 || $call->status >= 300) {
                $problems[] = 'A call to the API failed';

                break;
            }
        }

        foreach ($record->middleware as $step) {
            if ($step->answer instanceof Refused || ($step->answer instanceof Unknown && ! $record->end instanceof SentElsewhere)) {
                $problems[] = 'A middleware refused';

                break;
            }
        }

        return $problems;
    }

    /** Why the session the person had ended, in words. */
    private function sessionEnd(SessionEnd $why): string
    {
        return 'The session ended: '.match ($why) {
            SessionEnd::Expired => 'the token expired',
            SessionEnd::NotRenewed => 'the token could not be renewed',
            SessionEnd::Refused => 'the API refused the token',
        };
    }

    /** Whether something went wrong in the request: see problems(), which says what a problem is. */
    private function hasAProblem(RequestRecord $record): bool
    {
        return $this->problems($record) !== [];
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
                $step->answer instanceof Refused => 'bad',
                // Sent elsewhere is not an error: it has the colour of what led here, not the one of a refusal.
                $step->answer instanceof Redirected => 'sent',
                default => 'muted',
            },
        );
    }

    private function apiCall(ApiCall $call): DebugRowViewData
    {
        $headers = [];

        foreach ($call->sentHeaders as $name => $value) {
            $headers[] = "Sent {$name}: {$value}";
        }

        foreach ($call->answerHeaders as $name => $value) {
            $headers[] = "Answered {$name}: {$value}";
        }

        $cells = [
            $this->short($call->source),
            $call->method,
            $this->pathOf($call),
            $call->status === 0 ? 'No answer' : (string) $call->status,
            $this->milliseconds($call->durationMs),
            (string) $call->tries,
            $call->problem ?? '',
            implode(' ', $call->spanIds),
        ];

        return new DebugRowViewData(
            $cells,
            $call->status >= 200 && $call->status < 300 ? ($call->tries > 1 ? 'muted' : 'good') : 'bad',
            [
                $this->answer($call->answer),
                // The headers of a call of a login, and of a record that waited in the session, are never kept.
                new DebugFoldViewData(match (count($headers)) {
                    0 => 'Not kept',
                    1 => '1 header',
                    default => count($headers).' headers',
                }, $headers),
            ],
        );
    }

    /**
     * What an API answered, as a summary: how much came in sight, and the
     * rest folded under it. Never a value of a field: the record has none.
     */
    private function answer(?ApiAnswer $answer): DebugFoldViewData
    {
        // A call that failed, a call of a login, and a record that waited in the session have no summary.
        if ($answer === null) {
            return new DebugFoldViewData('None');
        }

        $lines = [];

        if ($answer instanceof ListAnswer) {
            $lines[] = 'Records: '.$answer->records;
            $lines[] = 'Pagination: '.$this->pagination($answer->pagination);
        }

        $can = $answer instanceof ListAnswer || $answer instanceof RecordAnswer ? $answer->can : [];
        $may = [];

        foreach ($can as $what => $allowed) {
            $may[] = $what.' '.($allowed ? 'yes' : 'no');
        }

        $lines[] = 'Fields: '.($answer->fields === [] ? 'none' : implode(', ', $answer->fields));
        $lines[] = 'Can: '.($may === [] ? 'the API does not say' : implode(', ', $may));
        $lines[] = 'Size: '.number_format($answer->bytes).' bytes';

        return new DebugFoldViewData(
            $answer instanceof ListAnswer
                ? $answer->records.($answer->records === 1 ? ' record, ' : ' records, ').$this->size($answer->bytes)
                : '1 record, '.$this->size($answer->bytes),
            $lines,
        );
    }

    /** How a list is cut in pages, in words. */
    private function pagination(Pagination|CursorPagination|null $pagination): string
    {
        if ($pagination instanceof Pagination) {
            return "page {$pagination->page} of {$pagination->totalPages}, {$pagination->pageSize} a page, {$pagination->total} in all";
        }

        if ($pagination instanceof CursorPagination) {
            return 'by cursor, '
                .($pagination->pageSize === null ? '' : "{$pagination->pageSize} a page, ")
                .($pagination->next === null ? 'no next page' : 'a next page')
                .', '.($pagination->previous === null ? 'no previous page' : 'a previous page');
        }

        return 'not cut in pages';
    }

    /** A size a person reads at a glance. */
    private function size(int $bytes): string
    {
        return match (true) {
            $bytes < 1024 => $bytes.' B',
            $bytes < 1024 * 1024 => number_format($bytes / 1024, 1).' KB',
            default => number_format($bytes / (1024 * 1024), 1).' MB',
        };
    }

    /** The path of a call with its query, as the API was asked. */
    private function pathOf(ApiCall $call): string
    {
        return $call->path.($call->query === '' ? '' : '?'.$call->query);
    }

    /**
     * The headers of the request, folded until they are asked for. Only a
     * page that is drawn has them: the update of a block shares the ones of
     * its page.
     *
     * @return list<DebugTableViewData>
     */
    private function headers(RequestRecord $record): array
    {
        if ($record->headers === []) {
            return [];
        }

        $rows = [];

        foreach ($record->headers as $name => $value) {
            $rows[] = new DebugRowViewData([$name, $value]);
        }

        return [new DebugTableViewData('Request headers', ['Header', 'Value'], $rows, '', open: false)];
    }

    /**
     * The blocks of a page that was drawn, each with its time and its calls.
     *
     * @return list<DebugTableViewData>
     */
    private function blocks(RequestRecord $record): array
    {
        if ($record->block !== null || $record->pageClass === null || $record->end instanceof SentElsewhere) {
            return [];
        }

        return [new DebugTableViewData(
            'Blocks',
            ['Block', 'Time', 'API calls'],
            array_map(fn (BlockRun $block): DebugRowViewData => new DebugRowViewData([
                $this->short($block->block),
                $this->milliseconds($block->durationMs),
                $block->apiCalls === [] ? 'None' : implode(', ', array_map(
                    fn (ApiCall $call): string => "{$call->method} {$this->pathOf($call)} ".($call->status === 0 ? 'No answer' : (string) $call->status),
                    $block->apiCalls,
                )),
            ]), $record->blocks),
            match ($record->blocksApart) {
                0 => 'This page has no block.',
                1 => 'The block of this page loads apart, when it is seen: it has an entry of its own, an update of the block.',
                default => "The {$record->blocksApart} blocks of this page load apart, when they are seen: each has an entry of its own, an update of the block.",
            },
        )];
    }

    /** What was asked of a block, as it would be written: the arguments only of a method Trama defines. */
    private function asked(BlockCall $call): string
    {
        return $call instanceof TramaMethodCall
            ? $call->method.'('.implode(', ', $call->arguments).')'
            : $call->method.', a method of the project: its arguments are not shown';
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

    /** The email of who is signed in, or the username when the API gave no email. */
    private function handleOf(User $user): string
    {
        return $user->email ?? (string) $user->username;
    }
}
