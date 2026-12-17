<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Data\DataContext;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Action\ConfirmationFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\GalleryCityPage;
use Trama\Screen\Gallery\GalleryCloseAction;
use Trama\Screen\Gallery\GalleryReopenAction;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\Table\ColumnFactory;

/**
 * @internal
 */
final class ActionStory extends Story
{
    public function __construct(private ColumnFactory $column) {}

    public function title(): string
    {
        return 'Action';
    }

    public function description(): string
    {
        return 'An operation on one record, with a class of its own: its label, whether it is there for the record, what it asks before it runs, and what it does. It stands at the end of a row of a table, above the link of the row, and in a block of actions of a page. One with fields or a confirmation opens in a modal; one with neither runs at the click. In the gallery an action runs nothing.';
    }

    public function cases(): array
    {
        $rows = [
            ['id' => 'lisbon', 'name' => 'Lisbon', 'country' => 'Portugal', 'closed' => false],
            ['id' => 'manchester', 'name' => 'Manchester', 'country' => 'United Kingdom', 'closed' => true],
            ['id' => 'turin', 'name' => 'Turin', 'country' => 'Italy', 'closed' => false],
        ];

        return [
            StoryCase::tableWithActions(
                'In a row: each action that is there for the row, at its end. A city that is open can be closed, one that is closed reopened',
                fn (ActionFactory $action, DataContext $context): array => [
                    $action->use(GalleryCloseAction::class),
                    $action->use(GalleryReopenAction::class),
                ],
                fn () => [$this->column->text('name')->label('City'), $this->column->text('country')],
                $rows,
            ),
            StoryCase::tableWithActions(
                'In a row that opens a page: the actions stand above the link of the row, and a click on one does not open the row',
                fn (ActionFactory $action, DataContext $context): array => [
                    $action->use(GalleryCloseAction::class),
                    $action->use(GalleryReopenAction::class),
                ],
                fn () => [$this->column->text('name')->label('City'), $this->column->text('country')],
                $rows,
                fn (DataContext $context, NextStepFactory $nextStep): OpenInPage => $nextStep->openInPage(GalleryCityPage::class, city: (string) $context->model?->id),
            ),
            StoryCase::actionsBlock('On a page: a block of actions, side by side, each there when it is visible for the record', fn (ActionFactory $action): array => [
                $action->use(GalleryCloseAction::class),
                $action->use(GalleryReopenAction::class),
            ]),
            StoryCase::actionModal('Its modal, with fields: the question, its message, the fields, and the buttons to run it and to cancel', 'Close', fn (ConfirmationFactory $confirmation, FieldFactory $field): array => [
                'confirmation' => $confirmation->ask('Close this city?', 'Its looms stop until it opens again.'),
                'fields' => [$field->textarea('reason')->required()],
            ]),
            StoryCase::actionModal('Its modal, a confirmation alone', 'Close', fn (ConfirmationFactory $confirmation, FieldFactory $field): array => [
                'confirmation' => $confirmation->ask('Close this city?', 'Its looms stop until it opens again.'),
                'fields' => [],
            ]),
            StoryCase::actionModal(
                'Its modal after the API answered that the data is not valid: its message under the field, and what was typed kept',
                'Close',
                fn (ConfirmationFactory $confirmation, FieldFactory $field): array => [
                    'confirmation' => $confirmation->ask('Close this city?', 'Its looms stop until it opens again.'),
                    'fields' => [$field->textarea('reason')->required()],
                ],
                values: ['reason' => 'Rain'],
                errors: ['reason' => ['Write at least ten letters.']],
            ),
        ];
    }
}
