<?php

declare(strict_types=1);

namespace App\Customers;

use Trama\Data\DataContext;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\Page\Page;
use Trama\Screen\Screen;

/**
 * One customer, at /customers/{id}, and in a slide-over over the list: what
 * the API has of it, Block or Unblock, and a form that changes its name and
 * its email. All read the same reference, built from the address, so the
 * customer is read once for them. Save writes through the source, and says
 * the display reloads, by its name; so does blocking, here.
 */
final class CustomerPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Customer '.$context->route('id');
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        $customer = $block->record(CustomerSource::class, $context->route('id'));

        return [
            $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
                $display->section([
                    $display->text($customer?->name)->label('Name'),
                    $display->text($customer?->email)->label('Email'),
                    $display->text($customer?->group?->label)->label('Group'),
                    $display->text($customer === null ? null : ($customer->blocked ? 'Blocked' : 'Active'))->label('Status'),
                ])->columns(2, from: Screen::Medium),
            ])->record($customer)->name(CustomerBlock::Details),

            $block->actions(fn (ActionFactory $action): array => [
                $action->use(BlockCustomerAction::class)->nextStep($this->afterBlocking(...)),
                $action->use(UnblockCustomerAction::class)->nextStep($this->afterBlocking(...)),
            ])->record($customer)->name(CustomerBlock::Actions),

            $block->section([
                $block->form(fn (FieldFactory $field): array => [
                    $field->text('name')->required(),
                    $field->text('email')->required(),
                ])
                    ->record($customer)
                    ->actions(fn (ActionFactory $action): array => [
                        $action->submit('Save', $this->save(...)),
                        $action->cancel(),
                    ]),
            ])->title('Edit'),
        ];
    }

    /**
     * After Block or Unblock on this page: the actions draw again, and the
     * display shows the new status. The notification is the one of the
     * action.
     */
    private function afterBlocking(DataContext $context, NextStepFactory $nextStep): DoNothing
    {
        return $nextStep->doNothing()->reloadBlocks([CustomerBlock::Details]);
    }

    /** Sends the name and the email to the API, which validates them, and stays: the display shows the customer as it is now. */
    private function save(DataContext $context, NextStepFactory $nextStep): DoNothing
    {
        $context->source(CustomerSource::class)->update($context);

        return $nextStep->doNothing()
            ->reloadBlocks([CustomerBlock::Details])
            ->notify('Customer saved.');
    }
}
