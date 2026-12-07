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

    /** How long a call waits for an answer before it fails. */
    public function timeoutInSeconds(): int;

    /**
     * How many times a read is tried again after a failure that may pass: no
     * answer, 502, 503, 504, or 429 with a short wait asked for. 0 turns it
     * off. A write is never tried again.
     */
    public function readRetries(): int;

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

    /**
     * The names of the query whose value must not be read by whoever looks at
     * what was sent, such as a key the API takes in the address. The record
     * of a call keeps such a name with "[hidden]" in the place of its value.
     * A name is matched whole, as it is written in the query.
     *
     * @return list<string>
     */
    public function hiddenQueryNames(): array;

    /** The answer of a list, split into its records, its pagination and what the person may do. */
    public function readList(ApiResponse $response): ApiList;

    /** The answer of one record, split into its attributes, its version and what the person may do. */
    public function readRecord(ApiResponse $response): ApiRecord;

    /** The answer of a failed call, as a message to show and the messages of each field. */
    public function readError(ApiResponse $response): ApiError;
}
