<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;

/**
 * The page a row of a table of the gallery opens: one city, named in the
 * address. Its title comes from the address, and its record is a reference
 * built from it, as on any page of one record. It is registered with the
 * gallery, in debug mode only.
 *
 * @internal
 */
final class GalleryCityPage extends Page
{
    public function title(DataContext $context): string
    {
        return ucwords(str_replace('-', ' ', $context->route('city')));
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        $city = $block->record(GalleryCitySource::class, $context->route('city'));

        return [
            $block->display(fn (DisplayFactory $display, ?Model $city): array => [
                $display->section([
                    $display->text($city instanceof GalleryCity ? $city->name : null)->label('City'),
                    $display->text($city?->id)->label('In an address'),
                ])->columns(2),
            ])->record($city),
        ];
    }
}
