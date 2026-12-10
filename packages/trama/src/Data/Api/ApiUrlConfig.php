<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Trama\ConfigException;

/**
 * The choices about the address of a call to an API.
 */
final class ApiUrlConfig
{
    /** @var list<string> */
    private array $hiddenKeys = [];

    /** @var list<string> */
    private array $filtersInPath = [];

    /**
     * Keys of the query whose value never appears in anything Trama shows or
     * writes of a call, such as a key the API takes in the address: the
     * record of a call keeps such a key with "[hidden]" in the place of its
     * value. The call is sent with the value. A key is matched whole, as it
     * is written in the query. None is hidden by default.
     */
    public function hideKeys(string ...$keys): static
    {
        foreach ($keys as $key) {
            if (trim($key) === '') {
                throw new ConfigException('A key of a query to hide has at least one character, and it was given an empty one.');
            }

            if (! in_array($key, $this->hiddenKeys, true)) {
                $this->hiddenKeys[] = $key;
            }
        }

        return $this;
    }

    /**
     * Filters that go in the address of the call, not in its query: path()
     * reads them from the criteria it receives, with Criteria::filter(). They
     * are named as the model names them. A filter named here that a table
     * does not declare is not an error: a source serves more than one table.
     * None by default.
     */
    public function filtersInPath(string ...$names): static
    {
        foreach ($names as $name) {
            if (trim($name) === '') {
                throw new ConfigException('A filter that goes in the address has a name of at least one character, and it was given an empty one.');
            }

            if (! in_array($name, $this->filtersInPath, true)) {
                $this->filtersInPath[] = $name;
            }
        }

        return $this;
    }

    /**
     * The keys of the query that are hidden.
     *
     * @return list<string>
     */
    public function resolvedHiddenKeys(): array
    {
        return $this->hiddenKeys;
    }

    /**
     * The filters that go in the address, not in the query.
     *
     * @return list<string>
     */
    public function resolvedFiltersInPath(): array
    {
        return $this->filtersInPath;
    }
}
