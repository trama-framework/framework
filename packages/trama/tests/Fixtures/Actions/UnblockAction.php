<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Actions;

use Trama\Data\DataContext;
use Trama\Screen\Action\ModelAction;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Tests\Fixtures\Data\Customer;

/**
 * Unblocks a customer that is blocked, at the click.
 *
 * @extends ModelAction<Customer>
 */
final class UnblockAction extends ModelAction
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
        $context->source(BlockableSource::class)->unblock($context);

        return $nextStep->doNothing()->notify('Customer unblocked.');
    }
}
