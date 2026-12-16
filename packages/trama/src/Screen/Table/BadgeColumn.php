<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use Trama\Answered;
use Trama\Screen\Color;
use Trama\Screen\Part\HasIcon;
use Trama\Screen\Part\IconPart;
use Trama\Screen\Piece\BadgePiece;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\TextPiece;
use Trama\Screen\Screen;
use Trama\Screen\Service\StyleClasses;

/**
 * A column that shows the text of each row in a badge: in a small rounded
 * label, on a background of its colour, so a state reads at a glance. It
 * reads a text only, and a missing value draws no badge: a short dash takes
 * its place. Its badge is the badge piece, with icon() before its text. Its
 * colour is the one of color(), on every screen or from a screen, the colour
 * of every row; or, data of each row, the one the function of badge()
 * answers for it. It is the one column whose function is not its text:
 * another text is a property of the model. It has wrap(),
 * horizontalAlignment() and verticalAlignment(), as the column of each type.
 */
final class BadgeColumn extends ValueColumn
{
    use HasIcon;

    /** The function that answers the colour of the badge of each row, or null for the colour of color(). */
    private ?Closure $badgeColor = null;

    /** The icon of the badge each text is drawn in, or null for none. */
    protected ?IconPart $icon = null;

    /**
     * A badge column of this name, its colour answered for each row by the
     * function, or the one of color() with none.
     *
     * @internal Built by ColumnFactory::badge().
     *
     * @param  ?Closure(never): Color  $color  receives the row, of the type the source answers
     */
    public static function of(string $name, ?Closure $color): self
    {
        return clone (new self($name), ['badgeColor' => $color]);
    }

    protected function reads(): string
    {
        return 'a text';
    }

    protected function pieceOf(mixed $value, CellFactory $cell): ?TextPiece
    {
        return $value === null || is_string($value) ? $cell->text($value) : null;
    }

    /**
     * The badge of one row: in the colour its function answers for the row,
     * or in the one of color(), on every screen and from each screen written.
     * A missing value has the badge of a missing value: its short dash.
     */
    protected function shown(TextPiece $value, mixed $row): Piece
    {
        // A missing value asks its function nothing: it draws no badge, its short dash.
        if ($value->isMissing()) {
            return new BadgePiece(null);
        }

        if ($this->badgeColor !== null) {
            $color = ($this->badgeColor)($row);

            if (! $color instanceof Color) {
                throw new ColumnException(Answered::refusal("The column [{$this->name}] has a badge whose function", 'a Color', $color)->getMessage());
            }

            return new BadgePiece($value->text, $color, $this->icon);
        }

        $badge = new BadgePiece($value->text, $this->color->base ?? Color::Default, $this->icon);

        foreach (Screen::cases() as $screen) {
            $color = $this->color->screens[$screen->key()] ?? null;
            $badge = $color === null ? $badge : $badge->color($color, $screen);
        }

        return $badge;
    }

    /** In a badge, the colour is the one of the badge: the text of the cell has none. */
    protected function textClasses(): string
    {
        return StyleClasses::wrap($this->wraps);
    }
}
