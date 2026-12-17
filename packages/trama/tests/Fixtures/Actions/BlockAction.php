<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Actions;

use Trama\Data\DataContext;
use Trama\Screen\Action\Confirmation;
use Trama\Screen\Action\ConfirmationFactory;
use Trama\Screen\Action\ModelAction;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Tests\Fixtures\Data\Customer;

/**
 * Blocks a customer that is not blocked, with a reason, after a question.
 *
 * @extends ModelAction<Customer>
 */
final class BlockAction extends ModelAction
{
    public function label(DataContext $context): string
    {
        return 'Block';
    }

    public function visible(DataContext $context): bool
    {
        return $context->model instanceof Customer && ! $context->model->blocked;
    }

    public function confirmation(ConfirmationFactory $confirmation, DataContext $context): Confirmation
    {
        return $confirmation->ask('Block this customer?', 'They will not be able to sign in.');
    }

    public function fields(FieldFactory $field, DataContext $context): array
    {
        return [$field->textarea('reason')->required()];
    }

    public function submit(DataContext $context, NextStepFactory $nextStep): DoNothing
    {
        $context->source(BlockableSource::class)->block($context);

        return $nextStep->doNothing()->notify('Customer blocked.');
    }
}
