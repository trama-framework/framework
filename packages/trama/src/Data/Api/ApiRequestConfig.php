<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Trama\ConfigException;
use Trama\Data\SortDirection;

/**
 * The choices about what goes in a call to an API: its size, its order, its
 * time, and its address.
 */
final class ApiRequestConfig
{
    /** What concerns the address of a call. */
    public readonly ApiUrlConfig $url;

    private int $timeout = 10;

    private int $readRetries = 1;

    private ?int $pageSize = null;

    /** @var ?array{string, SortDirection} */
    private ?array $sortBy = null;

    public function __construct()
    {
        $this->url = new ApiUrlConfig;
    }

    /** A copy a source changes without changing the one of its contract. */
    public function __clone()
    {
        $this->url = clone $this->url;
    }

    /** How many seconds a call waits for an answer before it fails. The default is 10. */
    public function timeout(int $seconds): static
    {
        if ($seconds < 1) {
            throw new ConfigException("A call to an API waits at least 1 second, and it was given {$seconds}.");
        }

        $this->timeout = $seconds;

        return $this;
    }

    /**
     * How many times a read is tried again after a failure that may pass: no
     * answer, 502, 503, 504, or 429 with a short wait asked for. 0 turns it
     * off. A write is never tried again. The default is 1.
     */
    public function readRetries(int $times): static
    {
        if ($times < 0) {
            throw new ConfigException("A read is tried again 0 times or more, and it was given {$times}.");
        }

        $this->readRetries = $times;

        return $this;
    }

    /**
     * How many records a list asks for in one page, when whoever asks says
     * none: a select whose options come from a source asks with it. It is
     * sent as it is given, never checked: an API that answers fewer, or
     * refuses, is answering. With none, the call goes with no size, and the
     * API answers its own default.
     */
    public function pageSize(int $records): static
    {
        if ($records < 1) {
            throw new ConfigException("A page asked of an API has at least 1 record, and it was given {$records}.");
        }

        $this->pageSize = $records;

        return $this;
    }

    /**
     * The order a list starts in, when whoever asks says none: a field of the
     * model and its direction. A table that says its own order wins. With
     * none, the call goes with no order, and the API answers in its own.
     */
    public function sortBy(string $field, SortDirection $direction = SortDirection::Ascending): static
    {
        if (trim($field) === '') {
            throw new ConfigException('The field a list is sorted by has at least one character, and it was given an empty one.');
        }

        $this->sortBy = [$field, $direction];

        return $this;
    }

    /** How many seconds a call waits for an answer before it fails. */
    public function resolvedTimeout(): int
    {
        return $this->timeout;
    }

    /** How many times a read is tried again after a failure that may pass. */
    public function resolvedReadRetries(): int
    {
        return $this->readRetries;
    }

    /** How many records a list asks for when whoever asks says none, or null to send no size. */
    public function resolvedPageSize(): ?int
    {
        return $this->pageSize;
    }

    /**
     * The field and the direction a list starts in, or null to send no order.
     *
     * @return ?array{string, SortDirection}
     */
    public function resolvedSortBy(): ?array
    {
        return $this->sortBy;
    }
}
