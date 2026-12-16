<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Trama\Data\Criteria;
use Trama\Data\Session;

/**
 * One API as a whole: where it is, how to reach it, and how it speaks.
 *
 * TramaApiContract is the default. An API that cannot be changed gets a class
 * of its own, which extends the default and writes only what differs.
 */
interface ApiContract
{
    /** The address of the API, such as https://api.example.com. */
    public function baseUrl(): string;

    /**
     * The choices that hold for the whole API: what goes in a call (its
     * time, its size, its order, the keys of a query never shown) and how a
     * model meets its names. It receives them with every default set, and
     * returns them with what differs changed. A source changes them again for
     * its own endpoint.
     */
    public function config(ApiConfig $config): ApiConfig;

    /**
     * The headers of every call, such as the one that carries the token.
     *
     * @return array<string, string>
     */
    public function headers(Session $session): array;

    /**
     * What a list is asking for, as the parameters of its address.
     *
     * @return array<string, scalar>
     */
    public function listQuery(Criteria $criteria): array;

    /** The answer of a list, split into its records, its pagination and what the person may do. */
    public function readList(ApiResponse $response): ApiList;

    /** The answer of one record, split into its attributes, its version and what the person may do. */
    public function readRecord(ApiResponse $response): ApiRecord;

    /**
     * The body of a write, from the values that are sent: the values of a
     * form, already under the names the API uses.
     *
     * @param  array<string, mixed>  $values
     * @return array<array-key, mixed>
     */
    public function writeBody(array $values): array;

    /**
     * The headers of a write, beside the ones of every call: the one that
     * carries the version the record was read with, so the API can refuse a
     * write over a record that changed meanwhile.
     *
     * @param  ?string  $version  the version of the record, or null when it has none or the write is of no record
     * @return array<string, string>
     */
    public function writeHeaders(?string $version): array;

    /** The answer of a failed call, as a message to show and the messages of each field. */
    public function readError(ApiResponse $response): ApiError;
}
