<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\ConfigException;

/**
 * The choices about the pages of a table, in its configuration.
 */
final class TablePaginationConfig
{
    private int $size = 25;

    private bool $controls = true;

    /** @var list<int> */
    private array $sizes = [];

    /** How many records a page has. The source is asked for pages of this size. The default is 25. */
    public function size(int $records): static
    {
        if ($records < 1) {
            throw new ConfigException("A page of a table has at least 1 record, and it was given {$records}.");
        }

        $this->size = $records;

        return $this;
    }

    /**
     * The sizes of a page the person may choose, at the foot of the table,
     * before the line that says what is shown: [10, 25, 50, 100]. The size
     * given by size() is one of them. The choice is kept in the address of
     * the page. Without sizes, the person does not choose.
     *
     * @param  list<int>  $records
     */
    public function sizes(array $records): static
    {
        if ($records === []) {
            throw new ConfigException('The sizes a person may choose are at least one, and it was given none.');
        }

        foreach ($records as $size) {
            // Written by a project: what it gave is checked, whatever its docblock said.
            $this->checkSize($size);
        }

        $this->sizes = array_values(array_unique($records));
        sort($this->sizes);

        return $this;
    }

    private function checkSize(mixed $size): void
    {
        if (! is_int($size) || $size < 1) {
            throw new ConfigException('A size a person may choose is a whole number of at least 1 record, and it was given ['.(is_scalar($size) ? var_export($size, true) : get_debug_type($size)).'].');
        }
    }

    /**
     * The table shows its first page and no way to another: no numbers, no
     * previous and next, no total. Nothing of a page is read from the address
     * or written to it. For a short list on a page that is not about it.
     */
    public function withoutControls(): static
    {
        $this->controls = false;

        return $this;
    }

    /** How many records a page has. */
    public function resolvedSize(): int
    {
        return $this->size;
    }

    /**
     * The sizes the person may choose, from the smallest, or none.
     *
     * @internal
     *
     * @return list<int>
     */
    public function resolvedSizes(): array
    {
        return $this->controls ? $this->sizes : [];
    }

    /** Whether the person can move to another page. */
    public function hasControls(): bool
    {
        return $this->controls;
    }
}
