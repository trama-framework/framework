<?php

declare(strict_types=1);

namespace Trama\Record;

use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use Trama\Data\Names;
use Trama\Data\Session;

/**
 * The record of one request while it is being written. Trama notes here what
 * it does: who it found signed in, each call to an API, each line it writes
 * to the log. The line goes to the log from here, so the log and the record
 * never tell two stories.
 *
 * It travels with the request it is about, and with nothing else: the
 * opening of a page has one, and each update of a block has its own.
 *
 * @internal
 */
final class Recording
{
    /** The name, among the attributes of a request, of the recording of that request. */
    public const string ATTRIBUTE = 'trama.recording';

    /** The header that carries the trace id of the request to an API, the one of W3C Trace Context. Written only here. */
    private const string TRACE_HEADER = 'traceparent';

    private readonly int $startedAt;

    private ?SignedIn $signedIn = null;

    /** @var list<ApiCall> */
    private array $apiCalls = [];

    /** @var list<LogLine> */
    private array $logs = [];

    /** @var list<RequestRecord> */
    private array $ledHere = [];

    private ?BlockCall $asked = null;

    private ?SessionEnd $sessionEnded = null;

    /** @var ?list<MiddlewareStep> what each middleware answered the last time it was asked again in this request, when it was */
    private ?array $answeredAgain = null;

    /** @var list<array{block: string, startedAt: int, endedAt: ?int, calls: list<ApiCall>}> the blocks that ran while the page opened */
    private array $blocks = [];

    /** The place, in the list of blocks, of the one that is running now. */
    private ?int $running = null;

    /** How many blocks of the page load apart, when they are seen. */
    private int $blocksApart = 0;

    /**
     * @param  string  $query  the query of the request, only when the request is a page that is drawn
     * @param  array<string, string>  $headers  the listed headers of the request, only when the request is a page that is drawn
     */
    public function __construct(
        public readonly string $traceId,
        private readonly string $method,
        private readonly string $address,
        private readonly ?string $panelClass,
        private readonly ?string $pageClass,
        private readonly ?string $block,
        private readonly LoggerInterface $logger,
        private readonly string $query = '',
        private readonly array $headers = [],
    ) {
        $this->startedAt = (int) hrtime(true);
    }

    /**
     * The path of an address, without its host and its query: what a record
     * keeps of an address, since a query can carry a code or a token.
     */
    public static function pathOf(string $address): string
    {
        $path = parse_url($address, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }

    /** The recording of a request, or null when Trama started none for it. */
    public static function of(Request $request): ?self
    {
        $recording = $request->attributes->get(self::ATTRIBUTE);

        return $recording instanceof self ? $recording : null;
    }

    /** Who was found signed in. Only the summary is kept: the token stays out. */
    public function foundSignedIn(?Session $session): void
    {
        // The API refused the token in the middle of the request, and nobody is found any more: who was signed in
        // until then stays said. Somebody signed in and a session that ended are two facts of one request.
        if ($session === null && $this->sessionEnded === SessionEnd::Refused) {
            return;
        }

        $this->signedIn = $session === null ? null : new SignedIn($session->user, $session->scopes, $session->expiresAt);
    }

    /**
     * A new id for one call to an API, the span of W3C Trace Context: 16
     * lowercase hexadecimal characters, never all zeros.
     */
    public function newSpanId(): string
    {
        do {
            $spanId = bin2hex(random_bytes(8));
        } while ($spanId === '0000000000000000');

        return $spanId;
    }

    /**
     * The headers one call to an API carries: the trace id of this request
     * and the span id of that call, as W3C Trace Context writes them.
     *
     * @return array<string, string>
     */
    public function traceHeaders(string $spanId): array
    {
        return [self::TRACE_HEADER => "00-{$this->traceId}-{$spanId}-01"];
    }

    /**
     * A call to an API ended: it is kept, and written to the log, as one line
     * however many times it was tried. A call the API refused, or that it did
     * not answer, writes a line of error too.
     *
     * @param  ?string  $exception  the class of the exception the call ends in, when it failed
     */
    public function calledAnApi(ApiCall $call, ?string $exception): void
    {
        $this->apiCalls[] = $call;

        if ($this->running !== null) {
            $this->blocks[$this->running]['calls'][] = $call;
        }

        $this->log('info', 'api_call', [
            'source' => $call->source,
            'method' => $call->method,
            'path' => $call->path,
            'status' => $call->status,
            'latency_ms' => (int) round($call->durationMs),
            'tries' => $call->tries,
        ]);

        if ($exception === null) {
            return;
        }

        $this->log('error', 'api_error', [
            'source' => $call->source,
            'method' => $call->method,
            'path' => $call->path,
            'status' => $call->status,
            'exception' => Names::shortClass($exception),
            'message' => $call->problem ?? '',
        ]);
    }

    /**
     * Writes a line to the log, and keeps it.
     *
     * @param  'debug'|'info'|'warning'|'error'  $level
     * @param  array<string, scalar|null>  $fields
     */
    public function log(string $level, string $event, array $fields): void
    {
        $line = new LogLine($level, $event, ['trace_id' => $this->traceId, ...$fields]);

        $this->logs[] = $line;
        $this->logger->log($line->level, $line->event, $line->fields);
    }

    /**
     * A block starts to run while the page opens: what is called from here
     * to blockEnded() is of that block. A page is a flat list of blocks, one
     * after the other.
     */
    public function blockStarted(string $block): void
    {
        $this->blockEnded();

        $this->blocks[] = ['block' => $block, 'startedAt' => (int) hrtime(true), 'endedAt' => null, 'calls' => []];
        $this->running = array_key_last($this->blocks);
    }

    /**
     * The page has blocks that load apart, when they are seen: each is a
     * request of its own, with a record of its own, and runs nothing here.
     */
    public function blocksLoadApart(int $count): void
    {
        $this->blocksApart = $count;
    }

    /** The block that was running was drawn, or failed. */
    public function blockEnded(): void
    {
        if ($this->running !== null) {
            $this->blocks[$this->running]['endedAt'] = (int) hrtime(true);
            $this->running = null;
        }
    }

    /**
     * The middleware of the page was asked again in the middle of the
     * request, for a block that was mounted while the page opened, and one
     * of them sent the person elsewhere. Whoever keeps the record of the
     * request keeps it with these steps: a redirect a middleware answered
     * has a step that says so.
     *
     * @param  list<MiddlewareStep>  $steps
     */
    public function theMiddlewareAnsweredAgain(array $steps): void
    {
        $this->answeredAgain = $steps;
    }

    /**
     * What each middleware answered the last time it was asked again in this
     * request, or null when it was asked only once, as the request arrived.
     *
     * @return ?list<MiddlewareStep>
     */
    public function answersOfTheLastAsking(): ?array
    {
        return $this->answeredAgain;
    }

    /** The session the person had stopped being good in this request, and why. */
    public function sessionEnded(SessionEnd $why): void
    {
        $this->sessionEnded = $why;
    }

    /** What was asked of the block this record is about. Of several methods asked in one update, the first is kept. */
    public function wasAsked(BlockCall $call): void
    {
        $this->asked ??= $call;
    }

    /**
     * @param  list<RequestRecord>  $records  the redirects that led to this request, oldest first
     */
    public function wasLedHereBy(array $records): void
    {
        $this->ledHere = $records;
    }

    /**
     * What happened so far, to be read.
     *
     * @param  list<MiddlewareStep>  $middleware  what each middleware answered, worked out by whoever ran them
     * @param  RequestEnd  $end  how the request ended
     */
    public function record(array $middleware, RequestEnd $end = new Drawn): RequestRecord
    {
        return new RequestRecord(
            traceId: $this->traceId,
            method: $this->method,
            address: $this->address,
            panelClass: $this->panelClass,
            pageClass: $this->pageClass,
            block: $this->block,
            durationMs: round(((int) hrtime(true) - $this->startedAt) / 1_000_000, 3),
            middleware: $middleware,
            signedIn: $this->signedIn,
            apiCalls: $this->apiCalls,
            logs: $this->logs,
            ledHere: $this->ledHere,
            end: $end,
            query: $this->query,
            headers: $this->headers,
            asked: $this->asked,
            sessionEnded: $this->sessionEnded,
            blocks: array_map(static fn (array $block): BlockRun => new BlockRun(
                $block['block'],
                round((($block['endedAt'] ?? (int) hrtime(true)) - $block['startedAt']) / 1_000_000, 3),
                $block['calls'],
            ), $this->blocks),
            blocksApart: $this->blocksApart,
        );
    }
}
