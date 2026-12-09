<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/**
 * @internal
 */
final class DisplayStory extends Story
{
    public function __construct(private DisplayFactory $display) {}

    public function title(): string
    {
        return 'Display';
    }

    public function description(): string
    {
        return 'The values of one record, each with its label above it. A value is a text the project already wrote; its size, its weight and the meaning of its colour can be said, and nothing else. On a narrow screen there is one value a line.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('Each size', fn () => [
                $this->display->value('Small', '1,204')->size(Size::Small),
                $this->display->value('Medium, the default', '1,204'),
                $this->display->value('Large', '1,204')->size(Size::Large),
                $this->display->value('Extra large', '1,204')->size(Size::ExtraLarge),
            ]),
            StoryCase::display('Each weight', fn () => [
                $this->display->value('Normal, the default', 'Acme Loom'),
                $this->display->value('Medium', 'Acme Loom')->weight(Weight::Medium),
                $this->display->value('Bold', 'Acme Loom')->weight(Weight::Bold),
            ]),
            StoryCase::display('Each colour', fn () => [
                $this->display->value('Default', 'Active'),
                $this->display->value('Muted', 'Archived')->color(Color::Muted),
                $this->display->value('Primary', 'Team plan')->color(Color::Primary),
                $this->display->value('Success', 'Paid')->color(Color::Success),
                $this->display->value('Warning', 'Due in 3 days')->color(Color::Warning),
                $this->display->value('Danger', 'Overdue')->color(Color::Danger),
                $this->display->value('Info', 'In review')->color(Color::Info),
            ]),
            StoryCase::display('A wide value: the room of two values, for a name', fn () => [
                $this->display->value('Signed in as', 'Ada Augusta King, Countess of Lovelace')->size(Size::Large)->weight(Weight::Bold)->wide(),
                $this->display->value('Login', 'ada')->color(Color::Muted),
                $this->display->value('Followers', '1,204')->size(Size::ExtraLarge),
            ]),
            StoryCase::display('A value that is missing', fn () => [
                $this->display->value('Name', 'Ada Lovelace')->weight(Weight::Bold),
                $this->display->value('Phone', null),
                $this->display->value('Notes', ''),
                $this->display->value('Open issues', '12')->size(Size::Large)->color(Color::Warning),
            ]),
        ];
    }
}
