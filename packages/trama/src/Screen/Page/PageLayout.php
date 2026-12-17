<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use LogicException;
use Trama\Data\Names;
use Trama\Screen\Block\ActionsBlock;
use Trama\Screen\Block\Block;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Block\FormBlock;
use Trama\Screen\Block\GridBlock;
use Trama\Screen\Block\ListBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Block\Placement;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Block\Tab;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Block\TabsBlock;
use Trama\Screen\ByScreen;
use Trama\Screen\Piece\ContainerPiece;
use Trama\Screen\Piece\NewLinePiece;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Screen;
use Trama\Screen\Service\StyleClasses;
use UnitEnum;

/**
 * Reads the blocks a page placed: the organisers, which place other blocks,
 * and the blocks that draw something, a table, a display or a form.
 *
 * The blocks that draw something are counted depth first, in the order they
 * are written, organisers or not. So the place of a block, and the names a
 * table keeps in the address, stay the same when a block is wrapped in a
 * section or in a grid. A block loads when it is seen, unless it comes
 * with its page: it says so, or an organiser around it does. A value of a
 * display placed among the blocks is refused: it belongs inside a display.
 *
 * @internal
 */
final readonly class PageLayout
{
    /**
     * The blocks that draw something, depth first, each as it loads: with
     * its page, when it says so or an organiser around it does.
     *
     * @param  array<array-key, mixed>  $placed  what blocks() of the page answered
     * @return list<TableBlock|DisplayBlock|FormBlock|ActionsBlock>
     */
    public function leaves(array $placed, string $pageClass): array
    {
        $leaves = [];

        $this->walk($placed, $pageClass, false, false, $leaves);

        // A name tells one block of a page from the others: it is by it that a submit says what reloads.
        $named = [];

        foreach ($leaves as $leaf) {
            if ($leaf->name === null) {
                continue;
            }

            if (in_array($leaf->name, $named, true)) {
                $name = self::nameOf($leaf->name);

                throw new LogicException("The page [{$pageClass}] has two blocks named [{$name}]. A name tells one block of a page from the others: give each block a case of its own.");
            }

            $named[] = $leaf->name;
        }

        return $leaves;
    }

    /** The name of a block as a message says it: the enum, without its namespace, and the case. */
    public static function nameOf(UnitEnum $name): string
    {
        return Names::shortClass($name::class).'::'.$name->name;
    }

    /**
     * What the function of a display answered, checked: pieces, and the
     * sections, rows and stacks that hold them, nested at any depth. A grid
     * is refused: a display has none.
     *
     * @param  array<array-key, mixed>  $answered
     */
    public function checkDisplay(array $answered, string $pageClass): void
    {
        $none = [];

        $this->walk($answered, $pageClass, true, false, $none);
    }

    /**
     * An organiser as the view of the blocks draws it, on a page, in the
     * gallery and inside a display: a grid, a row or a stack, a section, tabs,
     * each with what it holds, drawn by $inside; a display has every one but
     * the grid, refused before. Null for what organises nothing:
     * the place draws it.
     *
     * @param  Closure(list<mixed>): list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>  $inside  draws what an organiser holds, each item in a place of its own
     */
    public function organiser(mixed $item, Closure $inside): GridViewData|SectionViewData|ContainerViewData|TabsViewData|null
    {
        return match (true) {
            $item instanceof GridBlock => $this->drawnGrid($item, $inside($item->items)),
            $item instanceof ContainerPiece => new ContainerViewData($item->classes(), $inside($item->items)),
            $item instanceof SectionBlock => $this->drawnSection($item, $inside($item->items)),
            // Checked before, by the walk of the page or of the display: tabs only, each with something in it.
            $item instanceof TabsBlock => TabsViewData::of($item->labels(), array_map(
                static fn (mixed $tab): array => $tab instanceof Tab ? $inside($tab->items) : [],
                $item->tabs,
            )),
            default => null,
        };
    }

    /**
     * A grid as the view of the blocks draws it, as CSS draws a grid: its
     * columns on every screen and from each screen written, and each item in
     * its cell, with how many columns it takes and where it begins on every
     * screen and from each screen written.
     *
     * @param  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>  $contents  what each item draws, in the order of the items
     */
    public function drawnGrid(GridBlock $grid, array $contents): GridViewData
    {
        return self::cells(['trama-grid'], $grid->columns, $grid->items, $contents, [$grid->textClasses(), StyleClasses::verticalAlignment($grid->verticalAlignment), StyleClasses::gap($grid->gap)]);
    }

    /**
     * A section as the view of the blocks draws it: its box, its title, and
     * its body, which is a grid, of one column when the section says none.
     *
     * @param  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>  $contents  what each item draws, in the order of the items
     */
    public function drawnSection(SectionBlock $section, array $contents): SectionViewData
    {
        return new SectionViewData(
            title: $section->title?->viewData(),
            body: self::cells(['fi-section-content', 'trama-section-content', 'trama-grid'], $section->columns, $section->items, $contents, [StyleClasses::gap($section->gap), $section->textClasses()]),
            flush: $section->isFlush,
            verticalAlignment: StyleClasses::verticalAlignment($section->verticalAlignment),
        );
    }

    /**
     * The one drawing of columns and of the items in their cells, for a
     * grid and for the body of a section.
     *
     * @param  list<string>  $classes  the classes of the box, before those of its columns
     * @param  ByScreen<?int>  $columns
     * @param  list<mixed>  $items
     * @param  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>  $contents  what each item draws, in the order of the items
     * @param  list<string>  $services  the classes of its text, its alignments and its gap, the empty text for none
     */
    private static function cells(array $classes, ByScreen $columns, array $items, array $contents, array $services): GridViewData
    {
        [$columnClasses, $style] = self::byScreen('grid', $columns);
        $classes = [...$classes, ...$columnClasses, ...array_values(array_filter($services, static fn (string $class): bool => $class !== ''))];

        $cells = [];

        foreach ($items as $position => $item) {
            $placement = self::placementOf($item);
            [$spanClasses, $spanStyle] = self::byScreen('span', $placement->spans);
            [$startClasses, $startStyle] = self::byScreen('start', $placement->starts);
            $itemClasses = ['trama-grid-item', ...$spanClasses, ...$startClasses];

            if ($placement->full) {
                $itemClasses[] = 'trama-grid-full';
            }

            $cells[] = new GridItemViewData(implode(' ', $itemClasses), implode('; ', [...$spanStyle, ...$startStyle]), $contents[$position] ?? throw new LogicException('A grid or a section drew fewer items than it holds.'));
        }

        return new GridViewData(implode(' ', $classes), implode('; ', $style), $cells);
    }

    /**
     * The classes and the style of a number by screen: "trama-{kind}-{screen}"
     * and "--trama-{kind}-{screen}: n", "base" for every screen.
     *
     * @param  ByScreen<?int>  $byScreen
     * @return array{list<string>, list<string>}
     */
    private static function byScreen(string $kind, ByScreen $byScreen): array
    {
        [$classes, $style] = [[], []];

        foreach ($byScreen->written() as $key => $value) {
            $classes[] = "trama-{$kind}-{$key}";
            $style[] = "--trama-{$kind}-{$key}: {$value}";
        }

        return [$classes, $style];
    }

    /** Where an item stands in its grid: what it wrote, or one column where it falls, for an item of a project that says nothing. */
    private static function placementOf(mixed $item): Placement
    {
        $placement = is_object($item) && method_exists($item, 'placement') ? $item->placement() : null;

        return $placement instanceof Placement ? $placement : new Placement;
    }

    /**
     * The one walk of a layout, on a page and inside a display, with its
     * refusals: what makes no sense in one place is refused here, naming the
     * place. On a page, a grid, a row, a stack and a section hold blocks and
     * pieces, and the blocks that draw something are collected; inside a
     * display a section, a row and a stack hold pieces, and no block, and a
     * grid is refused.
     *
     * @param  array<array-key, mixed>  $items
     * @param  list<TableBlock|DisplayBlock|FormBlock|ActionsBlock>  $leaves
     */
    private function walk(array $items, string $pageClass, bool $inDisplay, bool $withPage, array &$leaves): void
    {
        $where = $inDisplay ? "A display of the page [{$pageClass}]" : "The page [{$pageClass}]";
        $factory = $inDisplay ? '$display' : '$block';

        foreach ($items as $item) {
            if ($item instanceof GridBlock) {
                // A display only brings its record: a section gives the columns there, and a row puts side by side.
                if ($inDisplay) {
                    throw new LogicException("{$where} has a grid. A display has no grid: it arranges nothing by itself. For columns, write \$display->section([...])->columns(3), which draws the box too; for items side by side with no box, \$display->row([...]).");
                }

                $this->checkGrid($item, $where);
                $this->walk($item->items, $pageClass, $inDisplay, $withPage || $item->comesWithPage, $leaves);

                continue;
            }

            if ($item instanceof SectionBlock) {
                if ($item->items === []) {
                    throw new LogicException($inDisplay
                        ? "{$where} has a section with nothing in it. A section holds at least one piece: \$display->section([\$display->text(...)])."
                        : "{$where} has a section with nothing in it. A section groups at least one block: \$block->section([\$block->table(...)]).");
                }

                if ($inDisplay && $item->isFlush) {
                    throw new LogicException("{$where} has a section written flush(). flush() takes the frame off the blocks a section holds; inside a display a section holds pieces, which have none: remove flush().");
                }

                $this->checkColumns($item->columns, $item->items, $where, $inDisplay ? 'piece' : 'block', 'section');
                $this->walk($item->items, $pageClass, $inDisplay, $withPage || $item->comesWithPage, $leaves);

                continue;
            }

            // Tabs hold tabs, and each tab what its place holds: blocks and pieces on a page, pieces in a display.
            if ($item instanceof TabsBlock) {
                foreach ($item->checked($where, $factory, $inDisplay ? 'piece' : 'block or piece') as $tab) {
                    $this->walk($tab->items, $pageClass, $inDisplay, $withPage || $item->comesWithPage, $leaves);
                }

                continue;
            }

            if ($item instanceof Tab) {
                throw TabsBlock::tabOutside($item, $where, $factory);
            }

            // A row or a stack holds what its place holds: blocks and pieces on a page, pieces in a display.
            if ($item instanceof ContainerPiece) {
                if ($item->items === []) {
                    $example = $inDisplay ? "\$display->{$item->name()}([\$display->text(...)])" : "\$block->{$item->name()}([\$block->display(...), \$block->display(...)])";

                    throw new LogicException("{$where} has a {$item->name()} with nothing in it. A {$item->name()} holds at least one ".($inDisplay ? 'piece' : 'block or piece').": {$example}.");
                }

                foreach ($item->items as $inside) {
                    if ($inside instanceof NewLinePiece) {
                        throw ContainerPiece::holdsANewLine();
                    }
                }

                $this->walk($item->items, $pageClass, $inDisplay, $withPage || $item->comesWithPage, $leaves);

                continue;
            }

            // A piece stands among the others, the width of its place: a text, a badge, a line across. A page and a
            // display stack what they hold: there is no line to break.
            if ($item instanceof NewLinePiece) {
                throw new LogicException($inDisplay
                    ? "{$where} has newLine(), which breaks a line of pieces. A display stacks its pieces: there is no line to break. For a line across, write {$factory}->separator()."
                    : "{$where} has newLine(), which breaks a line of pieces. A page stacks its blocks, one under the other: there is no line to break. For a line across, write {$factory}->separator().");
            }

            if ($item instanceof Piece) {
                continue;
            }

            if ($inDisplay) {
                throw self::notAPieceOfADisplay($pageClass, $item);
            }

            if ($item instanceof TableBlock || $item instanceof DisplayBlock || $item instanceof FormBlock || $item instanceof ActionsBlock) {
                $leaves[] = $withPage ? $item->withPage() : $item;

                continue;
            }

            // A list with no item says nothing.
            if ($item instanceof PieceBlock) {
                if ($item instanceof ListBlock && $item->items === []) {
                    throw new LogicException("{$where} has a list with no item. A list has at least one: \$block->list(['...']).");
                }

                continue;
            }

            throw self::cannotDraw($pageClass, $item);
        }
    }

    /** Inside a display stand pieces only: a block, or anything else, is refused, naming what it is. */
    private static function notAPieceOfADisplay(string $pageClass, mixed $item): LogicException
    {
        if ($item instanceof PieceBlock) {
            $kind = strtolower(Names::shortClass($item::class, 'Block'));

            return new LogicException("A display of the page [{$pageClass}] holds a {$kind}, a piece of a page. Inside a display, sections, rows and stacks hold the pieces of the display: place the {$kind} on the page, beside the display.");
        }

        if ($item instanceof TableBlock || $item instanceof DisplayBlock || $item instanceof FormBlock || $item instanceof ActionsBlock) {
            $kind = match (true) {
                $item instanceof TableBlock => 'table',
                $item instanceof DisplayBlock => 'display',
                $item instanceof ActionsBlock => 'block of actions',
                default => 'form',
            };

            return new LogicException("A display of the page [{$pageClass}] holds a {$kind}. Inside a display, sections, rows and stacks hold the pieces of the display, and no block: place the {$kind} on the page, beside the display.");
        }

        return self::notPieces($pageClass);
    }

    /** The function of a display answered something that is not its pieces. */
    public static function notPieces(string $pageClass): LogicException
    {
        return new LogicException("A display of the page [{$pageClass}] answered something that is not a list of pieces. Its function returns [\$display->text(...)->label('...'), ...], arranged, when it wants, in \$display->section([...]), \$display->row([...]) and \$display->stack([...]).");
    }

    /**
     * Refuses a grid of a page with nothing in it, and what a grid refuses
     * of its columns.
     *
     * @param  string  $where  the place of the grid, as a message names it: "The page [...]"
     */
    private function checkGrid(GridBlock $grid, string $where): void
    {
        if ($grid->items === []) {
            throw new LogicException("{$where} has a grid with no block. A grid places at least one block.");
        }

        $this->checkColumns($grid->columns, $grid->items, $where, 'block', 'grid');
    }

    /**
     * Refuses columns under 1, and an item that takes more columns, or
     * begins further, than its grid or its section ever has: the one check
     * of the columns of both.
     *
     * @param  ByScreen<?int>  $columns
     * @param  list<mixed>  $items
     * @param  string  $where  the place, as a message names it
     * @param  string  $what  what it holds there: "block" or "piece"
     * @param  string  $container  "grid" or "section"
     */
    public function checkColumns(ByScreen $columns, array $items, string $where, string $what, string $container): void
    {
        $columns = array_values($columns->written());

        foreach ($columns as $count) {
            if ($count < 1) {
                throw new LogicException("{$where} has a {$container} of {$count} columns. A {$container} has at least one column: ->columns(3, from: Screen::Medium).");
            }
        }

        $most = max([1, ...$columns]);

        foreach ($items as $item) {
            $placement = self::placementOf($item);

            foreach ($placement->spans->written() as $span) {
                if ($span < 1 || $span > $most) {
                    throw new LogicException("{$where} has a {$what} of a {$container} that takes {$span} columns, and the {$container} has at most {$most}. A {$what} takes from 1 column to the most the {$container} has: write ->span({$most}) or fewer, or give the {$container} more columns.");
                }
            }

            foreach ($placement->starts->written() as $start) {
                if ($start < 1 || $start > $most) {
                    throw new LogicException("{$where} has a {$what} of a {$container} that begins at the column {$start}, and the {$container} has at most {$most}. A {$what} begins at a column from 1 to the most the {$container} has.");
                }
            }
        }
    }

    /** The page placed something that is not a block of Trama. */
    public static function cannotDraw(string $pageClass, mixed $block): LogicException
    {
        return new LogicException("The page [{$pageClass}] has a block Trama cannot draw, a [".get_debug_type($block).']. A page builds its blocks with the block factory.');
    }
}
