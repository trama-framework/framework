<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Closure;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Sleep;
use Throwable;
use Trama\Data\Criteria;
use Trama\Data\Session;
use Trama\Record\ApiAnswer;
use Trama\Record\ApiCall;
use Trama\Record\ListAnswer;
use Trama\Record\RecordAnswer;
use Trama\Record\Recording;
use Trama\Texts;

/**
 * The tool a source talks to its API with. The address, the timeout, the
 * headers and the format all come from the contract of the API, so a source
 * writes none of that.
 *
 * A call that fails throws an ApiException, or the one of its status: a
 * validation with the messages of each field, a refusal, a record that is
 * not there, a conflict. A read whose failure may pass is tried again first,
 * as many times as the contract says. A write never is.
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
     * @param  ApiConfig  $config  the choices of the contract, as the source changed them
     */
    public function __construct(
        private Factory $http,
        private Translator $translator,
        private ApiContract $contract,
        private ApiConfig $config,
        private Session $session,
        private Recording $recording,
        private string $source,
    ) {}

    /**
     * The choices the calls are made with: the ones of the contract, changed
     * by the source.
     *
     * @internal Read by the source the tool was built for.
     */
    public function config(): ApiConfig
    {
        return $this->config;
    }

    /**
     * One record.
     *
     * @param  array<string, scalar>  $query
     */
    public function getOne(string $path, array $query = []): ApiRecord
    {
        return $this->get($path, $query, fn (ApiResponse $answer, int $bytes): array => [
            $record = $this->contract->readRecord($answer),
            new RecordAnswer($bytes, $this->fieldsOf($record), $record->can),
        ]);
    }

    /**
     * A list that is not cut in pages.
     *
     * @param  array<string, scalar>  $query
     */
    public function getCollection(string $path, array $query = []): ApiList
    {
        return $this->get($path, $query, $this->readsAList(...));
    }

    /** A page of a list, filtered and sorted as the criteria ask. */
    public function getPaginated(string $path, Criteria $criteria): ApiList
    {
        return $this->get($path, $this->contract->listQuery($criteria), $this->readsAList(...));
    }

    /**
     * Sends values to a path that creates or acts, and reads the record the
     * API answers: POST. It is never tried again.
     *
     * @param  array<string, mixed>  $values  what is sent, under the names the API uses; the contract writes the body from it
     */
    public function post(string $path, array $values = []): ApiRecord
    {
        return $this->write('POST', $path, $values, null);
    }

    /**
     * Sends the values of a record to its path and reads the record the API
     * answers: PUT. With a version, the API refuses the write when the record
     * changed since it was read. It is never tried again.
     *
     * @param  array<string, mixed>  $values  what is sent, under the names the API uses; the contract writes the body from it
     * @param  ?string  $version  the version the record was read with, which the contract writes in a header, or null to send none
     */
    public function put(string $path, array $values, ?string $version = null): ApiRecord
    {
        return $this->write('PUT', $path, $values, $version);
    }

    /**
     * Sends some values of a record to its path and reads the record the API
     * answers: PATCH. It is never tried again.
     *
     * @param  array<string, mixed>  $values  what is sent, under the names the API uses; the contract writes the body from it
     * @param  ?string  $version  the version the record was read with, which the contract writes in a header, or null to send none
     */
    public function patch(string $path, array $values, ?string $version = null): ApiRecord
    {
        return $this->write('PATCH', $path, $values, $version);
    }

    /**
     * Deletes what is at a path: DELETE. Nothing is read of the answer. It is
     * never tried again.
     *
     * @param  ?string  $version  the version the record was read with, which the contract writes in a header, or null to send none
     */
    public function delete(string $path, ?string $version = null): void
    {
        $this->call('DELETE', $path, [], null, $this->contract->writeHeaders($version), 0, static fn (): array => [null, null]);
    }

    /**
     * A write that answers a record. The body and the headers of a write are
     * the contract's to say.
     *
     * @param  array<string, mixed>  $values
     */
    private function write(string $method, string $path, array $values, ?string $version): ApiRecord
    {
        return $this->call($method, $path, [], $this->contract->writeBody($values), $this->contract->writeHeaders($version), 0, fn (ApiResponse $answer, int $bytes): array => [
            $record = $this->contract->readRecord($answer),
            new RecordAnswer($bytes, $this->fieldsOf($record), $record->can),
        ]);
    }

    /**
     * A list as the contract reads it, and the summary of it the record keeps.
     *
     * @return array{ApiList, ListAnswer}
     */
    private function readsAList(ApiResponse $answer, int $bytes): array
    {
        $list = $this->contract->readList($answer);

        return [$list, new ListAnswer(
            $bytes,
            // The names of the first record stand for the names of all. An empty list has none.
            $list->items === [] ? [] : $this->fieldsOf($list->items[0]),
            count($list->items),
            $list->pagination,
            $list->can,
        )];
    }

    /**
     * The names of the fields of a record, as the contract read them. Never a value.
     *
     * @return list<string>
     */
    private function fieldsOf(ApiRecord $record): array
    {
        return array_map(strval(...), array_keys($record->attributes));
    }

    /**
     * A read: tried again, as many times as the configuration says, when its
     * failure may pass.
     *
     * @template T
     *
     * @param  array<string, scalar>  $query
     * @param  Closure(ApiResponse, int): array{T, ?ApiAnswer}  $read  what the contract reads, and the summary of it
     * @return T
     */
    private function get(string $path, array $query, Closure $read): mixed
    {
        return $this->call('GET', $path, $query, null, [], $this->config->request->resolvedReadRetries(), $read);
    }

    /**
     * Asks the API and hands the answer to the contract, through $read. The
     * call is noted once, after the contract read the answer, with the
     * summary of what it read. When the contract throws while it reads an
     * answer that succeeded, the call is noted with its status and no
     * summary, and what was thrown goes up.
     *
     * @template T
     *
     * @param  array<string, scalar>  $query
     * @param  ?array<array-key, mixed>  $body  the body of a write, as the contract wrote it, or null for a call with none
     * @param  array<string, string>  $headers  the headers of a write, as the contract wrote them
     * @param  int  $retriesLeft  how many times it is tried again when its failure may pass: none for a write
     * @param  Closure(ApiResponse, int): array{T, ?ApiAnswer}  $read  what the contract reads, and the summary of it
     * @return T
     */
    private function call(string $method, string $path, array $query, ?array $body, array $headers, int $retriesLeft, Closure $read): mixed
    {
        $startedAt = (int) hrtime(true);
        $tries = 1;
        $timeout = $this->config->request->resolvedTimeout();
        $spanIds = [$this->recording->newSpanId()];
        $response = $this->send($method, $path, $query, $body, $headers, $timeout, $spanIds[0]);

        while ($retriesLeft > 0 && ($wait = $this->waitBeforeRetrying($response)) !== null) {
            Sleep::for($wait)->milliseconds();

            // An API that did not answer has already cost a whole timeout.
            $timeout = $response === null ? max(1, intdiv($timeout, 2)) : $timeout;
            $spanIds[] = $spanId = $this->recording->newSpanId();
            $response = $this->send($method, $path, $query, $body, $headers, $timeout, $spanId);
            $retriesLeft--;
            $tries++;
        }

        $hasBody = $body !== null;

        if ($response === null) {
            $failure = new ApiException(0, new ApiError($this->message('unreachable')));

            $this->note($method, $hasBody, $path, $query, 0, $startedAt, (int) hrtime(true), $tries, $spanIds, [], $failure, null);

            throw $failure;
        }

        // The body is read once: its size is counted from the very text that is decoded.
        $raw = $response->body();
        $endedAt = (int) hrtime(true);
        $decoded = json_decode($raw, true);

        $answerHeaders = $this->headersOf($response);

        $answer = new ApiResponse(
            $response->status(),
            is_array($decoded) ? $decoded : [],
            $answerHeaders,
        );

        if ($response->successful()) {
            try {
                [$read, $summary] = $read($answer, strlen($raw));
            } catch (Throwable $thrown) {
                $this->note($method, $hasBody, $path, $query, $answer->status, $startedAt, $endedAt, $tries, $spanIds, $answerHeaders, null, null);

                throw $thrown;
            }

            $this->note($method, $hasBody, $path, $query, $answer->status, $startedAt, $endedAt, $tries, $spanIds, $answerHeaders, null, $summary);

            return $read;
        }

        $error = $this->contract->readError($answer);
        $failure = ApiException::ofStatus($answer->status, $error->message === '' ? new ApiError($this->message('failed'), $error->fields) : $error);

        $this->note($method, $hasBody, $path, $query, $answer->status, $startedAt, $endedAt, $tries, $spanIds, $answerHeaders, $failure, null);

        throw $failure;
    }

    /**
     * Notes the call in the record of the request, which writes it to the
     * log: one call, however many times it was tried. Only what may be shown
     * is kept: the path, the query with the hidden keys of the configuration
     * already replaced, the listed headers, and of an error its message, with
     * the token taken out should the API have repeated it there. A query
     * written inside the path is not kept: no name of it can be told. Nothing
     * of the body of a write is kept: it is what a person typed.
     *
     * @param  bool  $hasBody  whether a body was sent, and so its Content-Type
     * @param  array<string, scalar>  $query
     * @param  list<string>  $spanIds  the span id of each try
     * @param  array<string, string>  $answerHeaders  every header of the last answer, or none when the API did not answer
     * @param  int  $endedAt  when the answer arrived: what the contract takes to read it is not time of the call
     * @param  ?ApiAnswer  $answer  the summary of what the contract read, for a call that succeeded
     */
    private function note(string $method, bool $hasBody, string $path, array $query, int $status, int $startedAt, int $endedAt, int $tries, array $spanIds, array $answerHeaders, ?ApiException $failure, ?ApiAnswer $answer): void
    {
        $message = $failure?->error->message;

        if ($message !== null && $this->session->token !== '') {
            $message = str_replace($this->session->token, '[token]', $message);
        }

        $this->recording->calledAnApi(new ApiCall(
            source: $this->source,
            method: $method,
            path: (string) strtok($path, '?'),
            status: $status,
            durationMs: round(($endedAt - $startedAt) / 1_000_000, 3),
            tries: $tries,
            problem: $message,
            spanIds: $spanIds,
            query: $this->shownQuery($query),
            // Only what Trama itself set, with its own values: a header of the contract, or a value it changed, may be a key.
            sentHeaders: ['Accept' => self::ACCEPT, ...($hasBody ? ['Content-Type' => self::ACCEPT] : []), ...$this->recording->traceHeaders(array_last($spanIds) ?? '')],
            answerHeaders: $this->shownAnswerHeaders($answerHeaders),
            answer: $answer,
        ), $failure === null ? null : $failure::class);
    }

    /**
     * The query as it was sent, as text, with the value of each key the
     * configuration hides replaced. A name is matched whole, as written.
     * The value is replaced here, before the record has it.
     *
     * @param  array<string, scalar>  $query
     */
    private function shownQuery(array $query): string
    {
        $hidden = $this->config->request->url->resolvedHiddenKeys();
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
     * @param  ?array<array-key, mixed>  $body  the body of a write, sent as JSON, or null for a call with none
     * @param  array<string, string>  $headers  the headers of a write
     * @param  string  $spanId  the span id of this try, in its traceparent
     */
    private function send(string $method, string $path, array $query, ?array $body, array $headers, int $timeout, string $spanId): ?Response
    {
        try {
            $request = $this->http
                ->baseUrl($this->contract->baseUrl())
                ->timeout($timeout)
                // After the headers of the contract, so that nothing there takes its place.
                ->withHeaders([...$this->contract->headers($this->session), ...$headers, ...$this->recording->traceHeaders($spanId)])
                // A redirect would carry the token to wherever the answer points.
                ->withoutRedirecting()
                ->accept(self::ACCEPT);

            if ($method === 'GET') {
                return $request->get($path, $query);
            }

            // An empty body is still an object of JSON, never a list.
            return $request->send($method, $path, $body === null ? [] : ['json' => $body === [] ? (object) [] : $body]);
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
        return (new Texts($this->translator))->get("trama::api.{$name}");
    }
}
