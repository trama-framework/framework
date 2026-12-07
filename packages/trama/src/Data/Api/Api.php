<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Sleep;
use Trama\Data\Criteria;
use Trama\Data\Session;
use Trama\Record\ApiCall;
use Trama\Record\Recording;

/**
 * The tool a source talks to its API with. The address, the timeout, the
 * headers and the format all come from the contract of the API, so a source
 * writes none of that.
 *
 * A call that fails throws an ApiException. A read whose failure may pass is
 * tried again first, as many times as the contract says. A write never is.
 *
 * Every call carries the trace id of the request it is made for, and is noted
 * in the record of that request.
 */
final readonly class Api
{
    /** Milliseconds before a read is tried again, when the API asks for no other wait. */
    private const int RETRY_WAIT = 200;

    /** The longest wait an API may ask for, in milliseconds. Past it, the error is shown. */
    private const int LONGEST_RETRY_WAIT = 2000;

    /** What Trama asks every API to answer in. */
    private const string ACCEPT = 'application/json';

    /** The headers of an answer that a record keeps, in lower case. A written list, with the two families that tell a limit of rate. */
    private const array ANSWER_HEADERS = ['content-type', 'retry-after', 'link'];

    private const array RATE_LIMIT_HEADERS = ['ratelimit-', 'x-ratelimit-'];

    /** What is written in the place of the value of a name the contract declares hidden. */
    private const string HIDDEN = '[hidden]';

    /**
     * @internal It is built by Apis.
     *
     * @param  Recording  $recording  the record of the request the calls are made for
     * @param  string  $source  the class of the source that makes the calls
     */
    public function __construct(
        private Factory $http,
        private Translator $translator,
        private ApiContract $contract,
        private Session $session,
        private Recording $recording,
        private string $source,
    ) {}

    /**
     * One record.
     *
     * @param  array<string, scalar>  $query
     */
    public function getOne(string $path, array $query = []): ApiRecord
    {
        return $this->contract->readRecord($this->get($path, $query));
    }

    /**
     * A list that is not cut in pages.
     *
     * @param  array<string, scalar>  $query
     */
    public function getCollection(string $path, array $query = []): ApiList
    {
        return $this->contract->readList($this->get($path, $query));
    }

    /** A page of a list, filtered and sorted as the criteria ask. */
    public function getPaginated(string $path, Criteria $criteria): ApiList
    {
        return $this->contract->readList($this->get($path, $this->contract->listQuery($criteria)));
    }

    /**
     * @param  array<string, scalar>  $query
     */
    private function get(string $path, array $query): ApiResponse
    {
        $startedAt = (int) hrtime(true);
        $tries = 1;
        $timeout = $this->contract->timeoutInSeconds();
        $retriesLeft = $this->contract->readRetries();
        $spanIds = [$this->recording->newSpanId()];
        $response = $this->send($path, $query, $timeout, $spanIds[0]);

        while ($retriesLeft > 0 && ($wait = $this->waitBeforeRetrying($response)) !== null) {
            Sleep::for($wait)->milliseconds();

            // An API that did not answer has already cost a whole timeout.
            $timeout = $response === null ? max(1, intdiv($timeout, 2)) : $timeout;
            $spanIds[] = $spanId = $this->recording->newSpanId();
            $response = $this->send($path, $query, $timeout, $spanId);
            $retriesLeft--;
            $tries++;
        }

        if ($response === null) {
            $failure = new ApiException(0, new ApiError($this->message('unreachable')));

            $this->note($path, $query, 0, $startedAt, $tries, $spanIds, [], $failure);

            throw $failure;
        }

        $body = $response->json();

        $headers = $this->headersOf($response);

        $answer = new ApiResponse(
            $response->status(),
            is_array($body) ? $body : [],
            $headers,
        );

        if ($response->successful()) {
            $this->note($path, $query, $answer->status, $startedAt, $tries, $spanIds, $headers, null);

            return $answer;
        }

        $error = $this->contract->readError($answer);
        $failure = ApiException::ofStatus($answer->status, $error->message === '' ? new ApiError($this->message('failed'), $error->fields) : $error);

        $this->note($path, $query, $answer->status, $startedAt, $tries, $spanIds, $headers, $failure);

        throw $failure;
    }

    /**
     * Notes the call in the record of the request, which writes it to the
     * log: one call, however many times it was tried. Only what may be shown
     * is kept: the path, the query with the hidden names of the contract
     * already replaced, the listed headers, and of an error its message, with
     * the token taken out should the API have repeated it there. A query
     * written inside the path is not kept: no name of it can be told.
     *
     * @param  array<string, scalar>  $query
     * @param  list<string>  $spanIds  the span id of each try
     * @param  array<string, string>  $answerHeaders  every header of the last answer, or none when the API did not answer
     */
    private function note(string $path, array $query, int $status, int $startedAt, int $tries, array $spanIds, array $answerHeaders, ?ApiException $failure): void
    {
        $message = $failure?->error->message;

        if ($message !== null && $this->session->token !== '') {
            $message = str_replace($this->session->token, '[token]', $message);
        }

        $this->recording->calledAnApi(new ApiCall(
            source: $this->source,
            method: 'GET',
            path: (string) strtok($path, '?'),
            status: $status,
            durationMs: round(((int) hrtime(true) - $startedAt) / 1_000_000, 3),
            tries: $tries,
            problem: $message,
            spanIds: $spanIds,
            query: $this->shownQuery($query),
            // Only what Trama itself set, with its own values: a header of the contract, or a value it changed, may be a key.
            sentHeaders: ['Accept' => self::ACCEPT, ...$this->recording->traceHeaders(array_last($spanIds) ?? '')],
            answerHeaders: $this->shownAnswerHeaders($answerHeaders),
        ), $failure === null ? null : $failure::class);
    }

    /**
     * The query as it was sent, as text, with the value of each name the
     * contract declares hidden replaced. A name is matched whole, as written.
     * The value is replaced here, before the record has it.
     *
     * @param  array<string, scalar>  $query
     */
    private function shownQuery(array $query): string
    {
        $hidden = $this->contract->hiddenQueryNames();
        $shown = [];

        foreach ($query as $name => $value) {
            $shown[] = in_array($name, $hidden, true)
                ? rawurlencode($name).'='.self::HIDDEN
                : http_build_query([$name => $value], '', '&', PHP_QUERY_RFC3986);
        }

        return implode('&', $shown);
    }

    /**
     * Of the headers of an answer, the ones a record keeps.
     *
     * @param  array<string, string>  $headers
     * @return array<string, string>
     */
    private function shownAnswerHeaders(array $headers): array
    {
        $shown = [];

        foreach ($headers as $name => $value) {
            $lower = strtolower($name);

            if (in_array($lower, self::ANSWER_HEADERS, true) || array_any(self::RATE_LIMIT_HEADERS, static fn (string $family): bool => str_starts_with($lower, $family))) {
                $shown[$name] = $value;
            }
        }

        return $shown;
    }

    /**
     * The headers of an answer, each with its values joined as HTTP joins them.
     *
     * @return array<string, string>
     */
    private function headersOf(Response $response): array
    {
        $headers = [];

        foreach ($response->headers() as $name => $values) {
            $headers[(string) $name] = implode(', ', array_filter(is_array($values) ? $values : [$values], is_string(...)));
        }

        return $headers;
    }

    /**
     * The answer of the API, or null when it did not answer at all.
     *
     * @param  array<string, scalar>  $query
     * @param  string  $spanId  the span id of this try, in its traceparent
     */
    private function send(string $path, array $query, int $timeout, string $spanId): ?Response
    {
        try {
            return $this->http
                ->baseUrl($this->contract->baseUrl())
                ->timeout($timeout)
                // After the headers of the contract, so that nothing there takes its place.
                ->withHeaders([...$this->contract->headers($this->session), ...$this->recording->traceHeaders($spanId)])
                // A redirect would carry the token to wherever the answer points.
                ->withoutRedirecting()
                ->accept(self::ACCEPT)
                ->get($path, $query);
        } catch (ConnectionException) {
            return null;
        }
    }

    /**
     * How long to wait before a read is tried again, in milliseconds, or null
     * when trying again would not change the answer.
     *
     * Only a failure that may pass is tried again: no answer at all, a gateway
     * or an unavailable service (502, 503, 504), and too many requests (429)
     * when the API says how long to wait.
     */
    private function waitBeforeRetrying(?Response $response): ?int
    {
        if ($response === null) {
            return self::RETRY_WAIT;
        }

        if (! in_array($response->status(), [429, 502, 503, 504], true)) {
            return null;
        }

        $asked = $response->header('Retry-After');

        if (is_numeric($asked)) {
            $wait = (int) round((float) $asked * 1000);

            return $wait >= 0 && $wait <= self::LONGEST_RETRY_WAIT ? $wait : null;
        }

        return $response->status() === 429 ? null : self::RETRY_WAIT;
    }

    /** What is shown when the API gave no message of its own. */
    private function message(string $name): string
    {
        $message = $this->translator->get("trama::api.{$name}");

        return is_string($message) ? $message : '';
    }
}
