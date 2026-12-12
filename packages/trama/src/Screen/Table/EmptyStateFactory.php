<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use Trama\Screen\Part\Title;
use Trama\Screen\Part\TitleStyle;

/**
 * Builds what a table shows when it has no records, and what a display shows
 * when its record is not there.
 */
final readonly class EmptyStateFactory
{
    /**
     * An empty state with its main sentence, its title, and, when written, a
     * function that receives the style of the title and answers it changed:
     * fn (TitleStyle $title) => $title->icon(Icon::Users)->description('...').
     *
     * @param  ?Closure(TitleStyle): TitleStyle  $style
     */
    public function title(string $title, ?Closure $style = null): EmptyState
    {
        return new EmptyState(Title::of($title, $style));
    }
}
