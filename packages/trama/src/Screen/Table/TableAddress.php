<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use LogicException;
use Trama\Data\Names;
use Trama\Screen\Page\Page;

/**
 * What a table keeps in the address of its page: its page, its cursor, the
 * column it is sorted by and the direction.
 *
 * The first table of a page uses the plain names: "page", "cursor", "sort"
 * and "dir". Every other table uses them after its own name: "order_item_page".
 *
 * Whatever comes from an address is what a stranger typed. It is read here,
 * one value at a time, and a value that is not what it should be is left out:
 * the table opens as if it were not there.
 *
 * @internal
 */
final readonly class TableAddress
{
    /**
     * What comes before the names of each table of a page, in the order the
     * page places them: nothing for the first, the name of the table for the
     * others.
     *
     * @param  class-string<Page>  $pageClass
     * @param  list<class-string<Table>>  $tableClasses
     * @return list<string>
     */
    public function prefixes(string $pageClass, array $tableClasses): array
    {
        $prefixes = [];

        foreach ($tableClasses as $position => $tableClass) {
            $prefix = $position === 0 ? '' : $this->nameOf($tableClass).'_';

            if (in_array($prefix, $prefixes, true)) {
                throw new LogicException("The page [{$pageClass}] has two tables that would keep their page and their sort under the same names in its address, [{$prefix}page] and the others: [{$tableClass}] and another one of the same name. Only the first table of a page may share its name with another one.");
            }

            $prefixes[] = $prefix;
        }

        return $prefixes;
    }

    /**
     * The values of one table, taken out of the query of an address.
     *
     * @param  array<array-key, mixed>  $query
     * @return array{page: mixed, cursor: mixed, sort: mixed, dir: mixed, filter: mixed, size: mixed}
     */
    public function of(array $query, string $prefix): array
    {
        return [
            'page' => $query[$prefix.'page'] ?? null,
            'cursor' => $query[$prefix.'cursor'] ?? null,
            'sort' => $query[$prefix.'sort'] ?? null,
            'dir' => $query[$prefix.'dir'] ?? null,
            // The filters, grouped: read by TableFilters, one declared filter at a time.
            'filter' => $query[$prefix.TableFilters::NAME] ?? null,
            'size' => $query[$prefix.'size'] ?? null,
        ];
    }

    /**
     * A size of a page: one of the sizes the table lets the person choose,
     * written in digits. Anything else is not one.
     *
     * @param  list<int>  $sizes
     */
    public function size(mixed $value, array $sizes): ?int
    {
        $size = $this->page($value);

        return $size !== null && in_array($size, $sizes, true) ? $size : null;
    }

    /**
     * A page: a whole number from 1 up, written in digits. Anything else is not one.
     */
    public function page(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 1 ? $value : null;
        }

        return is_string($value) && preg_match('/^[1-9][0-9]{0,8}$/', $value) === 1 ? (int) $value : null;
    }

    /**
     * A cursor: text. What it says is for the API to understand.
     */
    public function cursor(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * A column to sort by: one of those the table shows as sortable.
     *
     * @param  list<Column<object>>  $columns
     */
    public function sort(mixed $value, array $columns): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        foreach ($columns as $column) {
            if ($column->name === $value && $column->isSortable()) {
                return $value;
            }
        }

        return null;
    }

    /**
     * Whether a direction says "descending". Only "desc" does: "asc", and
     * anything that is neither, leaves the order ascending.
     */
    public function descending(mixed $value): bool
    {
        return $value === 'desc';
    }

    /**
     * What the address has to say for a table in this state, under the names
     * of that table. Null takes a name out of the address: the first page,
     * no cursor, no sort and the ascending direction are not written.
     *
     * @return array<string, ?string>
     */
    public function write(string $prefix, int $page, ?string $cursor, ?string $sortedBy, bool $descending): array
    {
        return [
            $prefix.'page' => $cursor === null && $page > 1 ? (string) $page : null,
            $prefix.'cursor' => $cursor,
            $prefix.'sort' => $sortedBy,
            $prefix.'dir' => $sortedBy !== null && $descending ? 'desc' : null,
        ];
    }

    /**
     * The name of a table in an address, from its class: OrderItemTable is "order_item".
     *
     * @param  class-string<Table>  $tableClass
     */
    private function nameOf(string $tableClass): string
    {
        $short = substr((string) strrchr('\\'.$tableClass, '\\'), 1);
        $name = Names::toSnakeCase(str_ends_with($short, 'Table') && $short !== 'Table' ? substr($short, 0, -5) : $short);

        // An anonymous class, or a name with anything an address would have to encode.
        return (string) preg_replace('/[^a-z0-9_]+/', '', $name);
    }
}
