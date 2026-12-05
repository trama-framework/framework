<?php

declare(strict_types=1);

namespace Trama\Record;

use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;

/**
 * Starts the recording of a request, with the trace id of that request.
 *
 * The trace id is made once for each request of a person and is kept with
 * that request: the opening of a page has one, and the updates of several
 * blocks that arrive together share the one of the request that carries them.
 *
 * @internal
 */
final readonly class Recordings
{
    /** The name, among the attributes of a request, of its trace id. */
    private const string TRACE_ID = 'trama.trace-id';

    public function __construct(private LoggerInterface $logger) {}

    /**
     * @param  Request  $request  the request of the person, which carries the trace id
     * @param  ?string  $block  the block that is updated, or null on the opening of a page
     */
    public function start(Request $request, ?string $panelClass, ?string $pageClass, ?string $block): Recording
    {
        return new Recording(
            traceId: $this->traceId($request),
            method: $request->getMethod(),
            // The path only: a query can carry a code or a token, as the return of a login does.
            address: '/'.ltrim($request->getPathInfo(), '/'),
            panelClass: $panelClass,
            pageClass: $pageClass,
            block: $block,
            logger: $this->logger,
        );
    }

    /**
     * The recording of a request, started and kept with it when it has none:
     * for a request that is not the opening of a page, such as a login.
     */
    public function of(Request $request, ?string $panelClass): Recording
    {
        $recording = Recording::of($request);

        if ($recording === null) {
            $recording = $this->start($request, $panelClass, null, null);
            $request->attributes->set(Recording::ATTRIBUTE, $recording);
        }

        return $recording;
    }

    private function traceId(Request $request): string
    {
        $traceId = $request->attributes->get(self::TRACE_ID);

        if (! is_string($traceId)) {
            $traceId = $this->newTraceId();
            $request->attributes->set(self::TRACE_ID, $traceId);
        }

        return $traceId;
    }

    /**
     * Made here, never taken from what the browser sent, not even a
     * traceparent: 32 lowercase hexadecimal characters, never all zeros, as
     * W3C Trace Context asks.
     */
    private function newTraceId(): string
    {
        do {
            $traceId = bin2hex(random_bytes(16));
        } while ($traceId === str_repeat('0', 32));

        return $traceId;
    }
}
