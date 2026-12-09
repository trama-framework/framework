<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Trama\ConfigException;

/**
 * The choices about the query of a call, in the configuration of its contract.
 */
final class ApiQueryConfig
{
    /** @var list<string> */
    private array $hidden = [];

    /**
     * Names of the query whose value must not be read by whoever looks at what
     * was sent, such as a key the API takes in the address. The record of a
     * call keeps such a name with "[hidden]" in the place of its value. A name
     * is matched whole, as it is written in the query. None is hidden by
     * default.
     */
    public function hide(string ...$names): static
    {
        foreach ($names as $name) {
            if (trim($name) === '') {
                throw new ConfigException('A name of a query to hide has at least one character, and it was given an empty one.');
            }

            if (! in_array($name, $this->hidden, true)) {
                $this->hidden[] = $name;
            }
        }

        return $this;
    }

    /**
     * The names of the query that are hidden.
     *
     * @return list<string>
     */
    public function resolvedHidden(): array
    {
        return $this->hidden;
    }
}
