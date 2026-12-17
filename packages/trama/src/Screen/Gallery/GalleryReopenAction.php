<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Trama\Data\DataContext;
use Trama\Screen\Action\ModelAction;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;

/**
 * An action of the gallery: opens a city that is closed, at the click. In
 * the gallery it runs nothing.
 *
 * @internal
 *
 * @extends ModelAction<GalleryRow>
 */
final class GalleryReopenAction extends ModelAction
{
    public function label(DataContext $context): string
    {
        return 'Reopen';
    }

    public function visible(DataContext $context): bool
    {
        return $context->model instanceof GalleryRow && $context->model->isTrue('closed');
    }

    public function submit(DataContext $context, NextStepFactory $nextStep): DoNothing
    {
        return $nextStep->doNothing()->notify('City reopened.');
    }
}
