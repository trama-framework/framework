<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Closure;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Form\TextField;
use Trama\Screen\Table\Column;
use Trama\Screen\Table\EmptyStateViewData;

/**
 * One state of a component in a story.
 *
 * What is drawn is what the closure builds, and the code shown under it is
 * read from that same closure, so the two cannot drift apart.
 *
 * @internal
 */
final readonly class StoryCase
{
    /**
     * @param  Closure(): (Field<object>|list<Column<object>>)  $build
     * @param  list<array<string, mixed>>  $rows  for a table: its rows
     * @param  ?int  $pageSize  for a table: how many rows a page has, or null when the rows are not cut in pages
     * @param  bool  $byCursor  for a table cut in pages: whether the pages are found by cursor, and not by number
     * @param  ?Closure(): list<TextField|SelectField>  $filters  for a table: its filters, or null when it has none
     * @param  array<string, string>  $filterValues  for a table with filters: what its address would say when the case opens
     */
    private function __construct(
        public string $name,
        public Closure $build,
        public array $rows,
        public ?EmptyStateViewData $emptyState,
        public ?int $pageSize = null,
        public bool $byCursor = false,
        public ?Closure $filters = null,
        public array $filterValues = [],
    ) {}

    /**
     * @param  Closure(): Field<object>  $build
     */
    public static function field(string $name, Closure $build): self
    {
        return new self($name, $build, [], null);
    }

    /**
     * @param  Closure(): list<Column<object>>  $build  the columns of the table
     * @param  list<array<string, mixed>>  $rows
     * @param  ?int  $pageSize  how many rows a page has, or null to show every row
     * @param  bool  $byCursor  whether the pages are found by cursor: previous and next, with no numbers and no total
     */
    public static function table(string $name, Closure $build, array $rows, EmptyStateViewData $emptyState, ?int $pageSize = null, bool $byCursor = false): self
    {
        return new self($name, $build, $rows, $emptyState, $pageSize, $byCursor);
    }

    /**
     * A table with filters. The code shown under it is the one of its filters.
     *
     * @param  Closure(): list<TextField|SelectField>  $filters
     * @param  Closure(): list<Column<object>>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, string>  $filterValues  what the address would say when the case opens: nothing, for a screen that only opened
     */
    public static function filteredTable(string $name, Closure $filters, Closure $columns, array $rows, EmptyStateViewData $emptyState, array $filterValues = []): self
    {
        return new self($name, $columns, $rows, $emptyState, filters: $filters, filterValues: $filterValues);
    }
}
