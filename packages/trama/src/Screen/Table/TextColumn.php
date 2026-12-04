<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Data\Ref;

/**
 * A column that shows a value as text. A reference to another record is
 * shown by its label.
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
                $value instanceof Ref => $value->label,
                default => '',
            },
        );
    }
}
