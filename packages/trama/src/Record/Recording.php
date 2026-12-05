<?php

declare(strict_types=1);

namespace Trama\Record;

use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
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

    public function __construct(
        public readonly string $traceId,
        private readonly string $method,
        private readonly string $address,
        private readonly ?string $panelClass,
        private readonly ?string $pageClass,
        private readonly ?string $block,
        private readonly LoggerInterface $logger,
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
            'exception' => substr((string) strrchr('\\'.$exception, '\\'), 1),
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
        );
    }
}
