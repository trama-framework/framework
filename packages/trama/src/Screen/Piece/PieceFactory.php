<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\GridBlock;
use Trama\Screen\Color;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\Screen;
use Trama\Screen\Shape;

/**
 * The pieces every place shares: a cell of a raw column, a display and a
 * page. Each place has a factory of its own that extends this one,
 * CellFactory, DisplayFactory and BlockFactory, and a piece written here is
 * in each of them. A project writes the factory of its place, never this one.
 */
abstract readonly class PieceFactory
{
    /** A text, escaped. size(), color() and weight() change how it is drawn. */
    public function text(string $text): TextPiece
    {
        return new TextPiece($text);
    }

    /** A text in a small rounded label, on a background of its colour. */
    public function badge(string $text, Color $color = Color::Default): BadgePiece
    {
        return new BadgePiece($text, $color);
    }

    /** An icon, at the size of the text. color() and label() change it. */
    public function icon(IconSet $icon): IconPiece
    {
        return new IconPiece($icon);
    }

    /** A picture at an address, its alternative for a screen reader. size() changes its height. */
    public function image(?string $url, string $alternative): ImagePiece
    {
        return new ImagePiece($url, $alternative);
    }

    /** The small picture of a person or of an organisation, or the initials of its name where there is none. */
    public function avatar(?string $url, string $name, Shape $shape = Shape::Circle): AvatarPiece
    {
        return new AvatarPiece($url, $name, $shape);
    }

    /** A small square of a colour written in hexadecimal, such as "d73a4a". */
    public function swatch(?string $color): SwatchPiece
    {
        return new SwatchPiece($color);
    }

    /**
     * A piece of code with its label above it, as it is written, or coloured
     * by the language grammar() names. hideLabel() keeps the label for a
     * screen reader alone. Null or the empty text is missing: a short dash.
     */
    public function code(string $label, ?string $code): CodePiece
    {
        return new CodePiece($label, $code);
    }

    /** The pieces after it start on a new line. */
    public function newLine(): NewLinePiece
    {
        return new NewLinePiece;
    }

    /** A line across the place, between the pieces before it and the ones after it. */
    public function separator(): SeparatorPiece
    {
        return new SeparatorPiece;
    }

    /**
     * A grid: its items in columns, in the order written, as a grid of CSS.
     * ->columns(3) has three columns on every screen, ->columns(3, from:
     * Screen::Medium) from that screen up; without columns(), as many equal
     * columns as items from Screen::Medium, and one column under it. Each
     * item says how many columns it takes with ->span() and where it begins
     * with ->start(), on every screen or from a screen. It holds blocks on a
     * page, values and pieces in a display, pieces in a cell.
     *
     * @param  list<mixed>  $items
     */
    public function grid(array $items): GridBlock
    {
        return new GridBlock($items);
    }

    /**
     * Items side by side, in the order written: pieces, grids, other
     * containers, and on a page its blocks. From a screen, a row from that
     * screen up and a stack under it. horizontalAlignment() places the group
     * and aligns its text, which its items inherit; verticalAlignment()
     * aligns the items with one another; gap() is the space between them.
     *
     * @param  list<mixed>  $items
     */
    public function row(array $items, ?Screen $from = null): ContainerPiece
    {
        return new ContainerPiece($items, isRow: true, from: $from);
    }

    /**
     * Items one under the other, with no box around them: pieces, grids,
     * other containers, and on a page its blocks. In a grid that
     * stretch()es, the stack is as tall as the tallest of its row, and each
     * block in it shares that height. horizontalAlignment() places the
     * items and aligns their text; gap() is the space between them.
     *
     * @param  list<mixed>  $items
     */
    public function stack(array $items): ContainerPiece
    {
        return new ContainerPiece($items);
    }
}
