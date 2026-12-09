<?php

declare(strict_types=1);

namespace Trama\Data\Api;

/**
 * The choices of an API contract, each with its default set. A contract
 * receives it in config(), changes what it wants different, and returns it.
 * The choices are grouped by what they are about: the pages of a list, the
 * calls, and the query.
 */
final class ApiConfig
{
    /** How the API cuts a list in pages. */
    public readonly ApiPaginationConfig $pagination;

    /** How long a call waits, and how many times a read is tried again. */
    public readonly ApiCallsConfig $calls;

    /** What of a query is never shown to whoever reads what was sent. */
    public readonly ApiQueryConfig $query;

    public function __construct()
    {
        $this->pagination = new ApiPaginationConfig;
        $this->calls = new ApiCallsConfig;
        $this->query = new ApiQueryConfig;
    }
}
