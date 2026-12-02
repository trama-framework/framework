<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Closure;
use Trama\Screen\Form\Field;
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
     */
    private function __construct(
        public string $name,
        public Closure $build,
        public array $rows,
        public ?EmptyStateViewData $emptyState,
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
     */
    public static function table(string $name, Closure $build, array $rows, EmptyStateViewData $emptyState): self
    {
        return new self($name, $build, $rows, $emptyState);
    }
}
