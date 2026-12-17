<?php

declare(strict_types=1);

namespace App\Customers;

use Trama\Data\DataContext;
use Trama\Screen\Action\ModelAction;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;

/**
 * Unblocks a customer that is blocked, at the click.
 *
 * @extends ModelAction<Customer>
 */
final class UnblockCustomerAction extends ModelAction
{
    public function label(DataContext $context): string
    {
        return 'Unblock';
    }

    public function visible(DataContext $context): bool
    {
        return $context->model instanceof Customer && $context->model->blocked;
    }

    public function submit(DataContext $context, NextStepFactory $nextStep): DoNothing
    {
        $context->source(CustomerSource::class)->unblock($context);

        return $nextStep->doNothing()->notify('Customer unblocked.');
    }
}
