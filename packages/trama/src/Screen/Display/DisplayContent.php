<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Trama\Screen\Block\GridBlock;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Piece\ContainerPiece;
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
            throw PageLayout::notPieces($pageClass);
        }

        $this->layout->checkDisplay($answered, $pageClass);

        /** @var list<Piece> checked: pieces, and what holds them */
        return array_values($answered);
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
}
