<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

/**
 * A piece that has a skeleton of its own while its display loads: a text has
 * a grey bar of its size, a text in Markdown a few of them. Any other piece is
 * drawn as it is.
 *
 * @internal
 */
interface DrawnWhileWaiting
{
    /** The piece while its place loads: grey bars where its text will be. */
    public function drawWaiting(): string;
}
