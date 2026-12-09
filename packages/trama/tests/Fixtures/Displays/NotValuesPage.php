<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Displays;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** A display whose function answers texts, not values. */
final class NotValuesPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Not values';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            // A project that answers the wrong thing, on purpose.
            $block->display(fn (DisplayFactory $display, Model $record): array => ['Name', $record->id])->record(CustomerSource::class, '1')->withPage(),
        ];
    }
}
