<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Trama\ConfigException;

/**
 * The choices about how an API cuts a list in pages, in the configuration of
 * its contract.
 */
final class ApiPaginationConfig
{
    private int $largestSize = 100;

    /**
     * The most records the API answers in one page. A select that takes its
     * options from a source asks for a page of this size. The default is 100.
     */
    public function largestSize(int $size): static
    {
        if ($size < 1) {
            throw new ConfigException("The largest page of an API is at least 1 record, and it was given {$size}.");
        }

        $this->largestSize = $size;

        return $this;
    }

    /** The most records the API answers in one page. */
    public function resolvedLargestSize(): int
    {
        return $this->largestSize;
    }
}
