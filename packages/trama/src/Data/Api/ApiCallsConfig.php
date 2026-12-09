<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Trama\ConfigException;

/**
 * The choices about the calls made to an API, in the configuration of its
 * contract.
 */
final class ApiCallsConfig
{
    private int $timeout = 10;

    private int $readRetries = 1;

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
}
