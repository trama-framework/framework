<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\Piece\TextLink;
use Trama\Screen\Piece\TextPiece;

/**
 * A column that shows a text. It reads a text only: a number, a boolean, a
 * date or a reference has the column of its type. Its function, the second
 * argument of text(), writes another text from the row: a cut, a join of two
 * properties, a translation. For a cell built from other pieces, an icon, an
 * avatar, a picture, the column is raw().
 */
final class TextColumn extends ValueColumn
{
    use WritesItsText;

    /** Where the text of each row leads, or null for nowhere. */
    private ?TextLink $link = null;

    /**
     * The text of each row leads somewhere, as a link of HTML, as link() of
     * a text piece: ->link('https://acme.test/help') to an address written
     * whole, or ->link(HelpPage::class) to a page of the panel, with the
     * values of its address by name, checked when the table is drawn. Every
     * row leads to the same address. For an address that depends on the
     * row, the column is raw(), with a text piece and its link(). An address
     * of another site opens in a new tab; an address that runs code, such as
     * javascript:, is refused, and so is an empty one; a null address leads
     * nowhere. The link of the text wins over the one of a row that opens a
     * page.
     *
     * @param  ?string  $address  an address written whole, the class of a page of the panel, or null for nowhere
     * @param  string  ...$values  for a page, the values of its address, each by its name
     */
    public function link(?string $address, string ...$values): static
    {
        return clone ($this, ['link' => TextLink::of($address, $values, "the column [{$this->name}]")]);
    }

    protected function reads(): string
    {
        return 'a text';
    }

    protected function pieceOf(mixed $value, CellFactory $cell): ?TextPiece
    {
        return $value === null || is_string($value) ? new TextPiece($value, link: $this->link) : null;
    }
}
