<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Sleep;
use Psr\Log\LoggerInterface;
use Trama\Data\Criteria;
use Trama\Data\Session;

/**
 * The tool a source talks to its API with. The address, the timeout, the
 * headers and the format all come from the contract of the API, so a source
 * writes none of that.
 *
 * A call that fails throws an ApiException. A read whose failure may pass is
 * tried again first, as many times as the contract says. A write never is.
 */
final readonly class Api
{
    /** Milliseconds before a read is tried again, when the API asks for no other wait. */
    private const int RETRY_WAIT = 200;

    /** The longest wait an API may ask for, in milliseconds. Past it, the error is shown. */
    private const int LONGEST_RETRY_WAIT = 2000;

    public function __construct(
        private Factory $http,
        private Translator $translator,
        private ApiContract $contract,
        private Session $session,
        private LoggerInterface $logger,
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
        $timeout = $this->contract->timeoutInSeconds();
        $retriesLeft = $this->contract->readRetries();
        $response = $this->send($path, $query, $timeout);

        while ($retriesLeft > 0 && ($wait = $this->waitBeforeRetrying($response)) !== null) {
            $this->logger->warning('A read of the API failed and is tried again.', [
                'path' => $path,
                'status' => $response?->status() ?? 0,
            ]);

            Sleep::for($wait)->milliseconds();

            // An API that did not answer has already cost a whole timeout.
            $timeout = $response === null ? max(1, intdiv($timeout, 2)) : $timeout;
            $response = $this->send($path, $query, $timeout);
            $retriesLeft--;
        }

        if ($response === null) {
            throw new ApiException(0, new ApiError($this->message('unreachable')));
        }

        $body = $response->json();

        $answer = new ApiResponse(
            $response->status(),
            is_array($body) ? $body : [],
            $this->headersOf($response),
        );

        if ($response->successful()) {
            return $answer;
        }

        $error = $this->contract->readError($answer);

        throw ApiException::ofStatus(
            $answer->status,
            $error->message === '' ? new ApiError($this->message('failed'), $error->fields) : $error,
        );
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
     */
    private function send(string $path, array $query, int $timeout): ?Response
    {
        try {
            return $this->http
                ->baseUrl($this->contract->baseUrl())
                ->timeout($timeout)
                ->withHeaders($this->contract->headers($this->session))
                // A redirect would carry the token to wherever the answer points.
                ->withoutRedirecting()
                ->acceptJson()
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
