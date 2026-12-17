<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Trama\Data\DataContext;
use Trama\Screen\Action\Confirmation;
use Trama\Screen\Action\ConfirmationFactory;
use Trama\Screen\Action\ModelAction;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;

/**
 * An action of the gallery: closes a city that is open. It asks before it
 * runs, and in the gallery it runs nothing.
 *
 * @internal
 *
 * @extends ModelAction<GalleryRow>
 */
final class GalleryCloseAction extends ModelAction
{
    public function label(DataContext $context): string
    {
        return 'Close';
    }

    public function visible(DataContext $context): bool
    {
        return $context->model instanceof GalleryRow && ! $context->model->isTrue('closed');
    }

    public function confirmation(ConfirmationFactory $confirmation, DataContext $context): Confirmation
    {
        return $confirmation->ask('Close this city?', 'Its looms stop until it opens again.');
    }

    public function submit(DataContext $context, NextStepFactory $nextStep): DoNothing
    {
        return $nextStep->doNothing()->notify('City closed.');
    }
}
