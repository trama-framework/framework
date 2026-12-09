<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Displays;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;
use Trama\Screen\Size;
use Trama\Screen\Weight;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** A page with one display of six values of the first customer, read through its source. */
final class CustomerCardPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'The first customer';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->display(function (DisplayFactory $display, Customer $customer): array {
                // What the function received, for the test to look at.
                config()->set('display-record', $customer);

                return [
                    $display->value('Name', $customer->name)->size(Size::Large)->weight(Weight::Bold),
                    $display->value('Email', $customer->email),
                    $display->value('City', $customer->billingAddress->city),
                    $display->value('Group', $customer->group?->label)->color(Color::Primary),
                    $display->value('Status', $customer->blocked ? 'Blocked' : 'Active')->color($customer->blocked ? Color::Danger : Color::Success),
                    $display->value('Customer since', $customer->createdAt->format('M Y'))->size(Size::Small)->color(Color::Muted),
                ];
            })->record(CustomerSource::class, '1')->withPage(),
        ];
    }
}
