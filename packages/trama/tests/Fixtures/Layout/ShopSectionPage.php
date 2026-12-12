<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** A section with two columns, two to one, each a display of the first customer: what the bench measures of a layout. */
final class ShopSectionPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'The first customer, in a section';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->section([
                $block->grid([
                    $block->display(fn (DisplayFactory $display, Customer $customer): array => [
                        $display->text($customer->name)->size(Size::Large)->label('Name'),
                        $display->text($customer->email)->label('Email'),
                        $display->text($customer->billingAddress->city)->label('City'),
                    ])->record(CustomerSource::class, '1')->withPage()->span(2, from: Screen::Medium),
                    $block->display(fn (DisplayFactory $display, Customer $customer): array => [
                        $display->text($customer->group?->label)->label('Group'),
                        $display->text($customer->createdAt->format('M Y'))->label('Customer since'),
                    ])->record(CustomerSource::class, '1')->withPage(),
                ])->columns(3, from: Screen::Medium),
            ])->title('Customer'),
        ];
    }
}
