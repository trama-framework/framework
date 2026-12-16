<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Data\Api\ApiError;
use Trama\Data\Api\ApiException;
use Trama\Data\DataContext;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\GalleryCitySource;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\NextStep\NextStepFactory;

/**
 * @internal
 */
final class FormStory extends Story
{
    public function __construct(
        private BlockFactory $block,
        private NextStepFactory $nextStep,
    ) {}

    public function title(): string
    {
        return 'Form';
    }

    public function description(): string
    {
        return 'A block that is a form: its fields, each bound by its name to a property of the record, and the buttons its page wrote. With a record it loads apart and starts from it; with none it starts empty. A submit runs a method of the page, which writes through a source and answers what the screen does next: what reloads, and what is notified. When the API refuses, the form stays and keeps what was typed. In the gallery a submit sends nothing.';
    }

    public function cases(): array
    {
        return [
            StoryCase::form('Empty: a form with no record, which creates', fn () => $this->block
                ->form(fn (FieldFactory $field): array => [
                    $field->text('name')->required(),
                    $field->textarea('notes'),
                    $field->checkbox('capital'),
                ])
                ->actions(fn (ActionFactory $action): array => [
                    $action->submit('Create', fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing()->notify('City created.')),
                    $action->submit('Create and add another', fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing()),
                    $action->cancel(),
                ])),
            StoryCase::form('With a record: each field starts from the property of its name', fn () => $this->block
                ->form(fn (FieldFactory $field): array => [
                    $field->text('name')->required(),
                    $field->text('id')->disabled(),
                ])
                ->record($this->block->record(GalleryCitySource::class, 'lisbon'))
                ->actions(fn (ActionFactory $action): array => [
                    $action->submit('Save', fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing()->notify('City saved.')),
                    $action->cancel(),
                ])),
            StoryCase::formSkeleton('Its skeleton, while its record loads: the form itself, every field empty and disabled', fn () => $this->block
                ->form(fn (FieldFactory $field): array => [
                    $field->text('name')->required(),
                    $field->text('id')->disabled(),
                ])
                ->record($this->block->record(GalleryCitySource::class, 'lisbon'))
                ->actions(fn (ActionFactory $action): array => [
                    $action->submit('Save', fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing()),
                    $action->cancel(),
                ])),
            StoryCase::form('After the API answered that the data is not valid: its message under each field, and what was typed kept', errors: ['name' => ['Another city already has this name.'], 'id' => ['Write the id in small letters.', 'The id cannot be changed once a city has districts.']], build: fn () => $this->block
                ->form(fn (FieldFactory $field): array => [
                    $field->text('name')->required(),
                    $field->text('id'),
                ])
                ->record($this->block->record(GalleryCitySource::class, 'lisbon'))
                ->actions(fn (ActionFactory $action): array => [
                    $action->submit('Save', fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing()),
                    $action->cancel(),
                ])),
            StoryCase::notification('The notification a step says: it leaves by itself after a while. The gallery keeps it', fn () => $this->nextStep->doNothing()->notify('City saved.')),
            StoryCase::notification('A refusal of the API, a 403, a 404 or a 409: its message, which stays until it is dismissed', fn () => ApiException::ofStatus(409, new ApiError('Someone else changed this city. Open it again to see what it has now.'))),
            StoryCase::notification('Anything else, such as a 500: a generic message and the code to quote to support', fn () => ApiException::ofStatus(500, new ApiError('SQLSTATE[HY000]: General error'))),
        ];
    }
}
