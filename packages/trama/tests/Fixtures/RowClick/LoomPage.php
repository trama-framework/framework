<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;

/** One loom, at /looms/{workshop}/{loom}: its title from its address, its record a reference built from it. */
final class LoomPage extends Page
{
    public function title(DataContext $context): string
    {
        return $context->route('workshop').'/'.$context->route('loom');
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        $loom = $block->record(LoomSource::class, $context->route('workshop').'/'.$context->route('loom'));

        return [
            $block->display(fn (DisplayFactory $display, ?Loom $loom): array => [
                $display->text($loom?->name)->label('Name'),
                $display->text($loom?->foundWith)->label('Found'),
            ])->record($loom),
        ];
    }
}
