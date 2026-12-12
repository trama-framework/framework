<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Displays;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** A display whose values are missing: one null, one empty. Its function types the record as a Model. */
final class MissingValuesPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Missing';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->display(fn (DisplayFactory $display, Model $record): array => [
                $display->text(null)->label('Phone'),
                $display->text('')->label('Notes'),
                $display->text($record->id)->label('Id'),
            ])->record(CustomerSource::class, '2')->withPage(),
        ];
    }
}
