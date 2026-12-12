<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Displays;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;

/** A display that says no record: a page has none of its own yet. */
final class NoRecordPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'No record';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->display(fn (DisplayFactory $display, Model $record): array => [
                $display->text($record->id)->label('Id'),
            ]),
        ];
    }
}
