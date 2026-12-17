<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\GalleryCitySource;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\NextStep\NextStepFactory;

/**
 * @internal
 */
final class TabsStory extends Story
{
    public function __construct(
        private BlockFactory $block,
        private DisplayFactory $display,
    ) {}

    public function title(): string
    {
        return 'Tabs';
    }

    public function description(): string
    {
        return 'What each tab holds, shown one tab at a time: the first is open, and a tab opens when its label is pressed. Tabs are a container, as a section is: on a page they hold blocks, and a block in a closed tab loads when its tab is opened; in a display they hold pieces; in a form, fields. The keys are the ones of the pattern of tabs of the web: the arrows move between the tabs, Home and End to the first and the last, Enter or Space opens one. The open tab is not kept in the address.';
    }

    public function cases(): array
    {
        return [
            StoryCase::layout('On a page: a display of a city in the first tab, text and a list in the second', fn () => $this->block->tabs([
                $this->block->tab('City', [
                    $this->block->display(fn (DisplayFactory $display, ?Model $city): array => [
                        $display->section([
                            $display->text($city instanceof GalleryCity ? $city->name : null)->label('City'),
                            $display->text($city?->id)->label('In an address'),
                        ])->columns(2),
                    ])->record($this->block->record(GalleryCitySource::class, 'lisbon')),
                ]),
                $this->block->tab('About', [
                    $this->block->text('Three looms work in the city.'),
                    $this->block->list(['Jacquard', 'Wide warp', 'Retired']),
                ]),
            ])),
            StoryCase::display('In a display: the pieces of a record, in two tabs', fn () => [
                $this->display->tabs([
                    $this->display->tab('Summary', [
                        $this->display->text('Acme Loom')->label('Name'),
                        $this->display->text('Lisbon')->label('City'),
                    ]),
                    $this->display->tab('Notes', [
                        $this->display->markdown('Weaves **wool** and *linen*.'),
                    ]),
                ]),
            ]),
            StoryCase::form('In a form, among its fields: every field of every tab is sent with the form', fn () => $this->block
                ->form(fn (FieldFactory $field): array => [
                    $field->text('name')->required(),
                    $field->tabs([
                        $field->tab('Contact', [$field->text('email'), $field->text('phone')]),
                        $field->tab('Address', [$field->textarea('street'), $field->text('city')]),
                    ]),
                ])
                ->actions(fn (ActionFactory $action): array => [
                    $action->submit('Save', fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing()),
                ])),
            StoryCase::form('In a form, after an answer that marked a field in a closed tab: that tab is open', errors: ['street' => ['Write the street and the number.']], build: fn () => $this->block
                ->form(fn (FieldFactory $field): array => [
                    $field->text('name')->required(),
                    $field->tabs([
                        $field->tab('Contact', [$field->text('email')]),
                        $field->tab('Address', [$field->textarea('street'), $field->text('city')]),
                    ]),
                ])
                ->actions(fn (ActionFactory $action): array => [
                    $action->submit('Save', fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing()),
                ])),
        ];
    }
}
