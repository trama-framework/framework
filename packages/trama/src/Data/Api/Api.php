<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Trama\Data\Criteria;
use Trama\Data\Session;

/**
 * The tool a source talks to its API with. The address, the timeout, the
 * headers and the format all come from the contract of the API, so a source
 * writes none of that.
 *
 * A call that fails throws an ApiException and is never repeated.
 */
final readonly class Api
{
    public function __construct(
        private Factory $http,
        private Translator $translator,
        private ApiContract $contract,
        private Session $session,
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
     * @return array<array-key, mixed>
     */
    private function get(string $path, array $query): array
    {
        try {
            $response = $this->http
                ->baseUrl($this->contract->baseUrl())
                ->timeout($this->contract->timeoutInSeconds())
                ->withHeaders($this->contract->headers($this->session))
                // A redirect would carry the token to wherever the answer points.
                ->withoutRedirecting()
                ->acceptJson()
                ->get($path, $query);
        } catch (ConnectionException) {
            throw new ApiException(0, new ApiError($this->message('unreachable')));
        }

        $body = $response->json();
        $body = is_array($body) ? $body : [];

        if ($response->successful()) {
            return $body;
        }

        $error = $this->contract->readError($response->status(), $body);

        throw ApiException::ofStatus(
            $response->status(),
            $error->message === '' ? new ApiError($this->message('failed'), $error->fields) : $error,
        );
    }

    /** What is shown when the API gave no message of its own. */
    private function message(string $name): string
    {
        $message = $this->translator->get("trama::api.{$name}");

        return is_string($message) ? $message : '';
    }
}
