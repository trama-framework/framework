<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use DateTimeImmutable;
use Trama\Data\Ref;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Color;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\Screen;

/**
 * The pieces every place shares: a cell of a raw column, a display and a
 * page. Each place has a factory of its own that extends this one,
 * CellFactory, DisplayFactory and BlockFactory, and a piece written here is
 * in each of them. A grid is not here: it is of a page only, in BlockFactory.
 * A project writes the factory of its place, never this one.
 */
abstract readonly class PieceFactory
{
    /**
     * A text, escaped. size(), color() and weight() change how it is drawn,
     * label() names it. Null or the empty text is missing: a short dash.
     */
    public function text(?string $text): TextPiece
    {
        return new TextPiece($text);
    }

    /**
     * A number, as PHP writes it: 2409, 0.5. It is a text piece: size(),
     * color(), weight() and label() are the ones of a text. Null is missing:
     * a short dash. Another way to write it, with its separators or its
     * currency, is a text: text(number_format($total, 2)).
     */
    public function number(int|float|null $number): TextPiece
    {
        return new TextPiece($number === null ? null : (string) $number);
    }

    /**
     * True or false, as the words "true" and "false", in a text piece. Null
     * is missing: a short dash. Other words are a text, and an icon is the
     * icon piece.
     */
    public function boolean(?bool $boolean): TextPiece
    {
        return new TextPiece($boolean === null ? null : ($boolean ? 'true' : 'false'));
    }

    /**
     * The day of a date, in a text piece, as the language of the application
     * writes it, such as "Dec 14, 2026", or with the letters the variable
     * TRAMA_DATE_FORMAT of the environment says. Over a date with an hour,
     * its day. Null is missing: a short dash.
     */
    public function date(?DateTimeImmutable $date): TextPiece
    {
        return new TextPiece($date === null ? null : DateText::ofTheApplication()->day($date));
    }

    /**
     * The day of a date and its hour, in a text piece, as the language of
     * the application writes them, such as "Dec 14, 2026, 7:45 AM", or with
     * the letters the variable TRAMA_DATETIME_FORMAT of the environment
     * says. The hour is the one the date has: the readers of a payload
     * answer it in the time zone of the application. Null is missing: a
     * short dash.
     */
    public function dateTime(?DateTimeImmutable $date): TextPiece
    {
        return new TextPiece($date === null ? null : DateText::ofTheApplication()->dayAndHour($date));
    }

    /**
     * A reference to another record, by its label, in a text piece. Null is
     * missing: a short dash.
     */
    public function ref(?Ref $ref): TextPiece
    {
        return new TextPiece($ref?->label);
    }

    /**
     * A text in a small rounded label, on a background of its colour, with
     * an icon before it when icon() is written. Null or the empty text draws
     * no badge: a short dash.
     */
    public function badge(?string $text, Color $color = Color::Default): BadgePiece
    {
        return new BadgePiece($text, $color);
    }

    /** An icon, at the size of the text. color() changes it; a hidden label is what a screen reader reads. */
    public function icon(IconSet $icon): IconPiece
    {
        return new IconPiece($icon);
    }

    /**
     * A picture at an address, its alternative for a screen reader. size()
     * gives it a height of the scale of the panel; width() and height() a
     * measure written as CSS writes a length, such as '100%' or '8rem'. One
     * measure keeps its proportion; both, or one and aspectRatio(), fill
     * that box, the picture cut where it does not fit. shape() cuts its
     * corners. Until its file arrives, its box is a grey skeleton.
     */
    public function image(?string $url, string $alternative): ImagePiece
    {
        return new ImagePiece($url, $alternative);
    }

    /**
     * The picture of a person or of an organisation, or the initials of its
     * name where there is none: a square, small and at the size of the text
     * beside it, or as wide as width() says, written as CSS writes a
     * length. A circle unless shape() says another shape.
     */
    public function avatar(?string $url, string $name): AvatarPiece
    {
        return new AvatarPiece($url, $name);
    }

    /** A small square of a colour written in hexadecimal, such as "d73a4a". */
    public function swatch(?string $color): SwatchPiece
    {
        return new SwatchPiece($color);
    }

    /**
     * A piece of code, as it is written, or coloured by the language
     * grammar() names. Null or the empty text is missing: a short dash.
     */
    public function code(?string $code): CodePiece
    {
        return new CodePiece($code);
    }

    /**
     * Keys and values: a map, such as the headers or the metadata of a
     * record, as two columns, a key and its value in each line, in the order
     * of the map; its first lines, $shown at most, and how many more it has.
     * A map that is null or empty is missing: a short dash.
     *
     * @param  ?array<array-key, scalar|null>  $entries
     */
    public function keyValues(?array $entries, int $shown = 10): KeyValuesPiece
    {
        return new KeyValuesPiece($entries, $shown);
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
     * A section: its items in a box, one under the other, or in as many
     * columns as ->columns(3) says, on every screen or from a screen, as a
     * grid of CSS; each item says how many it takes with ->span(), the
     * whole row with ->spanFull(), and where it begins with ->start(). It
     * has a head only when title() is written. horizontalAlignment() places
     * each item across its cell and aligns their text, as a grid does. It
     * holds blocks on a page, pieces in a display and in a cell, and at
     * least one.
     *
     * @param  list<mixed>  $items
     */
    public function section(array $items): SectionBlock
    {
        return new SectionBlock($items);
    }

    /**
     * Items side by side, in the order written: pieces, sections, other
     * containers, and on a page its blocks and its grids. From a screen, a row from that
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
     * Items one under the other, with no box around them: pieces, sections,
     * other containers, and on a page its blocks and its grids. In a grid that
     * stretches, verticalAlignment(VerticalAlignment::Stretch), the stack is as tall as the tallest of its row, and each
     * block in it shares that height. horizontalAlignment() places the
     * items and aligns their text, and a text that says its own stands at
     * that side of the stack; gap() is the space between them.
     *
     * @param  list<mixed>  $items
     */
    public function stack(array $items): ContainerPiece
    {
        return new ContainerPiece($items);
    }
}
