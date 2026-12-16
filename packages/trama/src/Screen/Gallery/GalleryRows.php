<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use LogicException;
use Trama\Data\Criteria;
use Trama\Data\CursorPagination;
use Trama\Data\DataContext;
use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Pagination;
use Trama\Data\SortDirection;
use Trama\Data\Source;

/**
 * The rows a story of the gallery writes, as a source answers them: with no
 * API, it filters, sorts and cuts them in pages where an API would. A text is
 * found anywhere in a value, whatever its case, and an option is the value
 * itself. A list is answered whole, or in numbered pages with a total, or in
 * pages by cursor, where a cursor is the position of the first row of a page.
 *
 * @internal
 *
 * @extends Source<GalleryRow>
 */
final class GalleryRows extends Source
{
    /**
     * @param  list<array<string, mixed>>  $rows  each with an "id", which names the row
     * @param  bool  $cut  whether the list is cut in pages, as the table asks; otherwise it is answered whole
     * @param  bool  $byCursor  for a list cut in pages: whether the pages are found by cursor, and not by number
     */
    public function __construct(
        private readonly array $rows = [],
        private readonly bool $cut = false,
        private readonly bool $byCursor = false,
    ) {}

    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        $rows = $this->sorted($this->filtered($this->rows, $criteria), $criteria);

        if (! $this->cut || $criteria->pageSize === null || $criteria->pageSize < 1) {
            return new ModelCollection(array_map(self::row(...), $rows));
        }

        $size = $criteria->pageSize;
        $total = count($rows);

        if ($this->byCursor) {
            $start = min(max(0, (int) $criteria->cursor), max(0, $total - 1));

            return new ModelCollection(array_map(self::row(...), array_slice($rows, $start, $size)), new CursorPagination(
                next: $start + $size < $total ? (string) ($start + $size) : null,
                previous: $start > 0 ? (string) max(0, $start - $size) : null,
                pageSize: $size,
            ));
        }

        return new ModelCollection(
            array_map(self::row(...), array_slice($rows, ($criteria->page - 1) * $size, $size)),
            new Pagination($total, $criteria->page, $size, max(1, (int) ceil($total / $size))),
        );
    }

    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        foreach ($this->rows as $row) {
            if (self::row($row)->id === $id) {
                return self::row($row);
            }
        }

        throw new LogicException("The gallery has no row [{$id}].");
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function filtered(array $rows, Criteria $criteria): array
    {
        $filters = array_filter($criteria->filters, static fn (mixed $value): bool => is_string($value) && $value !== '');

        return array_values(array_filter($rows, static function (array $row) use ($filters): bool {
            foreach ($filters as $name => $wanted) {
                $value = data_get($row, $name);

                $matches = is_bool($value)
                    ? ($value ? 'true' : 'false') === $wanted
                    : is_scalar($value) && (mb_stripos((string) $value, $wanted) !== false);

                if (! $matches) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function sorted(array $rows, Criteria $criteria): array
    {
        $by = $criteria->orderBy;

        if ($by === null) {
            return $rows;
        }

        usort($rows, static fn (array $a, array $b): int => data_get($a, $by) <=> data_get($b, $by));

        return $criteria->orderDir === SortDirection::Descending ? array_reverse($rows) : $rows;
    }

    /** @param  array<string, mixed>  $row */
    private static function row(array $row): GalleryRow
    {
        $id = $row['id'] ?? '';

        return new GalleryRow(is_scalar($id) ? (string) $id : '', new Meta, $row);
    }
}
