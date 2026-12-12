<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use LogicException;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Block\GridBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Piece\ContainerPiece;
use Trama\Screen\Piece\NewLinePiece;
use Trama\Screen\Piece\Piece;

/**
 * Reads what the function of a display answered: its pieces, laid out in
 * grids, rows, stacks and sections, nested at any depth. Inside a display
 * they hold pieces, and no block. The function is code of a project: what it
 * answers is checked here, whatever its docblock said.
 *
 * @internal
 */
final readonly class DisplayContent
{
    public function __construct(private PageLayout $layout) {}

    /**
     * The content of a display, checked: pieces, and the grids, rows, stacks
     * and sections that hold them.
     *
     * @return list<Piece>
     */
    public function of(mixed $answered, string $pageClass): array
    {
        if (! is_array($answered)) {
            throw self::notPieces($pageClass);
        }

        $content = [];

        foreach ($answered as $item) {
            $content[] = $this->checked($item, $pageClass);
        }

        return $content;
    }

    /**
     * Whether a section is anywhere in the content: then the sections are
     * the cards of the display, and it draws no frame of its own.
     *
     * @param  list<Piece>  $content
     */
    public static function holdsASection(array $content): bool
    {
        foreach ($content as $item) {
            if ($item instanceof SectionBlock) {
                return true;
            }

            /** @var list<Piece> $inside checked already */
            $inside = match (true) {
                $item instanceof GridBlock, $item instanceof ContainerPiece => $item->items,
                default => [],
            };

            if (self::holdsASection($inside)) {
                return true;
            }
        }

        return false;
    }

    private function checked(mixed $item, string $pageClass): Piece
    {
        if ($item instanceof GridBlock) {
            $this->layout->checkGrid($item, "The page [{$pageClass}]", 'piece');
            $this->of($item->items, $pageClass);

            return $item;
        }

        if ($item instanceof SectionBlock) {
            if ($item->items === []) {
                throw new LogicException("A display of the page [{$pageClass}] has a section with nothing in it. A section holds at least one piece: \$display->section([\$display->text(...)]).");
            }

            if ($item->isFlush) {
                throw new LogicException("A display of the page [{$pageClass}] has a section written flush(). flush() takes the frame off the blocks a section holds; inside a display a section holds pieces, which have none: remove flush().");
            }

            $this->of($item->items, $pageClass);

            return $item;
        }

        // A row or a stack holds pieces, grids and other containers, as the display does.
        if ($item instanceof ContainerPiece) {
            if ($item->items === []) {
                throw new LogicException("A display of the page [{$pageClass}] has a {$item->name()} with nothing in it. A {$item->name()} holds at least one piece: \$display->{$item->name()}([\$display->text(...)]).");
            }

            foreach ($item->items as $inside) {
                if ($inside instanceof NewLinePiece) {
                    throw ContainerPiece::holdsANewLine();
                }
            }

            $this->of($item->items, $pageClass);

            return $item;
        }

        // A piece stands among the others, the width of the display: a text, a badge, a line across. A display stacks what it holds.
        if ($item instanceof NewLinePiece) {
            throw new LogicException("A display of the page [{$pageClass}] has newLine(), which breaks a line of pieces. A display stacks its pieces: there is no line to break. For a line across, write \$display->separator().");
        }

        if ($item instanceof Piece) {
            return $item;
        }

        if ($item instanceof PieceBlock) {
            $kind = strtolower((string) preg_replace('/Block$/', '', substr((string) strrchr('\\'.$item::class, '\\'), 1)));

            throw new LogicException("A display of the page [{$pageClass}] holds a {$kind}, a piece of a page. Inside a display, grids and sections hold the pieces of the display: place the {$kind} on the page, beside the display.");
        }

        if ($item instanceof TableBlock || $item instanceof DisplayBlock) {
            $kind = $item instanceof TableBlock ? 'table' : 'display';

            throw new LogicException("A display of the page [{$pageClass}] holds a {$kind}. Inside a display, grids and sections hold the pieces of the display, and no block: place the {$kind} on the page, beside the display.");
        }

        throw self::notPieces($pageClass);
    }

    private static function notPieces(string $pageClass): LogicException
    {
        return new LogicException("A display of the page [{$pageClass}] answered something that is not a list of pieces. Its function returns [\$display->text(...)->label('...'), ...], laid out, when it wants, in \$display->grid([...]) and \$display->section([...]).");
    }
}
