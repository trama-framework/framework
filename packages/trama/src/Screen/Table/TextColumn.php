<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * A column that shows a value as text.
 *
 * @extends Column<TextCellViewData>
 */
class TextColumn extends Column
{
    public function view(): string
    {
        return 'trama::table.columns.text';
    }

    public function viewData(mixed $value): TextCellViewData
    {
        return new TextCellViewData(
            text: match (true) {
                is_string($value) => $value,
                is_int($value), is_float($value) => (string) $value,
                default => '',
            },
        );
    }
}
