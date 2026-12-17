<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Actions;

use Trama\Data\DataContext;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\Page\Page;
use Trama\Tests\Fixtures\Data\Customer;

/** One customer: its name, its actions, and a form of its name, at /customers/{id} and over the list. */
final class OneCustomerPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Customer '.$context->route('id');
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        $customer = $block->record(BlockableSource::class, $context->route('id'));

        return [
            $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->name)->label('Name')])->record($customer),
            $block->actions(fn (ActionFactory $action): array => [
                $action->use(BlockAction::class)->nextStep($this->afterBlocking(...)),
                $action->use(UnblockAction::class),
            ])->record($customer),
            $block->form(fn (FieldFactory $field): array => [$field->text('name')->required()])
                ->record($customer)
                ->actions(fn (ActionFactory $action): array => [
                    $action->submit('Save', $this->save(...)),
                    $action->cancel(),
                ]),
        ];
    }

    private function afterBlocking(DataContext $context, NextStepFactory $nextStep): DoNothing
    {
        return $nextStep->doNothing();
    }

    private function save(DataContext $context, NextStepFactory $nextStep): DoNothing
    {
        $context->source(BlockableSource::class)->update($context);

        return $nextStep->doNothing()->notify('Customer saved.');
    }
}
