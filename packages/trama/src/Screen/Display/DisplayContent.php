<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Trama\Screen\Page\PageLayout;
use Trama\Screen\Piece\Piece;

/**
 * Reads what the function of a display answered: its pieces, arranged in
 * sections, rows and stacks, nested at any depth. Inside a display they
 * hold pieces, and no block, and there is no grid. The function is code of a project: what it
 * answers is checked here, whatever its docblock said.
 *
 * @internal
 */
final readonly class DisplayContent
{
    public function __construct(private PageLayout $layout) {}

    /**
     * The content of a display, checked: pieces, and the sections, rows and
     * stacks that hold them.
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
}
