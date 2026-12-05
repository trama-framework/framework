<?php

declare(strict_types=1);

namespace Trama\Record;

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Trama\Data\Api\ApiError;
use Trama\Data\Api\ApiException;

/**
 * A middleware of the HTTP client for the calls an authenticator makes: each
 * call gets the traceparent of the request, with a span id of its own, and is
 * noted in the record of the request when it ends.
 *
 * What is noted is the method, the path without its query, the status, the
 * time, the span id and, when the API refused, the message it wrote. To
 * clean that message, the values the call sent (the fields of its body, its
 * query, the token of its Authorization header) are read while the call
 * ends, replaced in the message, and dropped: they are never kept, and the
 * body itself never reaches the record.
 *
 * @internal
 */
final readonly class NotedCall
{
    /**
     * @param  string  $source  the class of the authenticator that makes the calls
     * @param  string  $unreachable  what is noted when the API did not answer
     */
    public function __construct(
        private Recording $recording,
        private string $source,
        private string $unreachable,
    ) {}

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            $spanId = $this->recording->newSpanId();

            foreach ($this->recording->traceHeaders($spanId) as $name => $value) {
                $request = $request->withHeader($name, $value);
            }

            $startedAt = (int) hrtime(true);
            $promise = $handler($request, $options);
            $promise = $promise instanceof PromiseInterface ? $promise : Create::promiseFor($promise);

            return $promise->then(
                function (mixed $response) use ($request, $startedAt, $spanId): mixed {
                    if ($response instanceof ResponseInterface) {
                        $this->note($request, $response->getStatusCode(), $startedAt, $spanId, $this->problem($response));
                    }

                    return $response;
                },
                function (mixed $reason) use ($request, $startedAt, $spanId): PromiseInterface {
                    $this->note($request, 0, $startedAt, $spanId, $this->unreachable);

                    return Create::rejectionFor($reason);
                },
            );
        };
    }

    private function note(RequestInterface $request, int $status, int $startedAt, string $spanId, ?string $problem): void
    {
        $failed = $status < 200 || $status >= 300;

        $this->recording->calledAnApi(new ApiCall(
            source: $this->source,
            method: $request->getMethod(),
            path: $request->getUri()->getPath(),
            status: $status,
            durationMs: round(((int) hrtime(true) - $startedAt) / 1_000_000, 3),
            tries: 1,
            problem: $failed ? $this->withoutWhatWasSent($problem ?? '', $request) : null,
            spanIds: [$spanId],
        ), $failed ? ApiException::ofStatus($status, new ApiError(''))::class : null);
    }

    /**
     * The message the API wrote in an answer that is not a success, as a
     * problem of RFC 9457 writes it: "detail", or "title" when there is no
     * "detail".
     */
    private function problem(ResponseInterface $response): ?string
    {
        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            return null;
        }

        $body = $response->getBody();

        try {
            $answer = json_decode((string) $body, true, 16, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        } finally {
            // The authenticator reads the answer after this.
            if ($body->isSeekable()) {
                $body->rewind();
            }
        }

        foreach (['detail', 'title'] as $member) {
            if (is_array($answer) && is_string($answer[$member] ?? null) && $answer[$member] !== '') {
                return $answer[$member];
            }
        }

        return null;
    }

    /**
     * The message, with every value the call sent replaced. The values are
     * read here and dropped when this returns.
     */
    private function withoutWhatWasSent(string $message, RequestInterface $request): string
    {
        $sent = [];
        $collect = static function (mixed $value) use (&$sent): void {
            if (is_string($value) && $value !== '') {
                $sent[] = $value;
            }
        };

        $raw = (string) $request->getBody();

        if ($request->getBody()->isSeekable()) {
            $request->getBody()->rewind();
        }

        try {
            $body = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            parse_str($raw, $body);
        }

        $body = is_array($body) ? $body : [];
        array_walk_recursive($body, $collect);

        parse_str($request->getUri()->getQuery(), $query);
        array_walk_recursive($query, $collect);

        foreach ($request->getHeader('Authorization') as $header) {
            $parts = explode(' ', $header, 2);
            $collect($parts[1] ?? $parts[0]);
        }

        // The longest first, so that a value inside another one is not left half.
        usort($sent, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return str_replace($sent, '[hidden]', $message);
    }
}
