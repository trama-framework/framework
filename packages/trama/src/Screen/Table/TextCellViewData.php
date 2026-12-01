<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * What the view of one cell of a text column receives.
 */
final readonly class TextCellViewData
{
    public function __construct(public string $text) {}
}
