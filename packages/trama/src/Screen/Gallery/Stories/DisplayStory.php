<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * @internal
 */
final class DisplayStory extends Story
{
    public function __construct(
        private DisplayFactory $display,
        private BlockFactory $block,
    ) {}

    public function title(): string
    {
        return 'Display';
    }

    public function description(): string
    {
        return 'The values of one record, each with its label above it, or under it with labelBelow(), for a number that reads first. A value is a text the project already wrote; its size, its weight and the meaning of its colour can be said, and nothing else. The values may be laid out in the columns and the sections of a page; a display with a section draws no frame of its own, its sections are its cards. On a narrow screen everything stacks, in the written order.';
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
            StoryCase::display('Values in a grid: a name with twice the room of the login', fn () => [
                $this->display->grid([
                    $this->display->value('Signed in as', 'Ada Augusta King, Countess of Lovelace')->size(Size::Large)->weight(Weight::Bold)->span(2, from: Screen::Medium),
                    $this->display->value('Login', 'ada')->color(Color::Muted),
                ])->columns(3, from: Screen::Medium),
                $this->display->value('Followers', '1,204')->size(Size::ExtraLarge),
            ]),
            StoryCase::display('Values in sections, side by side: the sections are the cards', fn () => [
                $this->display->grid([
                    $this->block->section('Account', [
                        $this->display->grid([
                            $this->display->value('Signed in as', 'Ada Lovelace')->size(Size::Large)->weight(Weight::Bold)->span(2, from: Screen::Small),
                            $this->display->value('Login', 'ada')->color(Color::Muted),
                        ])->columns(3, from: Screen::Small),
                    ])->span(2, from: Screen::Medium),
                    $this->block->section('Numbers', [
                        $this->display->value('Public repositories', '12')->size(Size::ExtraLarge),
                        $this->display->value('Followers', '1,204')->size(Size::ExtraLarge),
                        $this->display->value('Following', '38')->size(Size::ExtraLarge),
                    ])->span(3, from: Screen::Medium),
                ])->columns(5, from: Screen::Medium),
            ]),
            StoryCase::display('A long name with its avatar: the name breaks beside the avatar, never under it, and the avatar follows its section', fn () => [
                $this->block->grid([
                    $this->block->section('At the top', [
                        $this->display->value('Signed in as', 'Ada Augusta King, Countess of Lovelace')->avatar(null)->size(Size::Large)->weight(Weight::Bold),
                    ]),
                    $this->block->section('In the middle', [
                        $this->display->value('Signed in as', 'Ada Augusta King, Countess of Lovelace')->avatar(null)->size(Size::Large)->weight(Weight::Bold),
                    ])->verticalAlignment(VerticalAlignment::Center),
                    $this->block->section('At the bottom', [
                        $this->display->value('Signed in as', 'Ada Augusta King, Countess of Lovelace')->avatar(null)->size(Size::Large)->weight(Weight::Bold),
                    ])->verticalAlignment(VerticalAlignment::Bottom),
                ])->stretch(),
            ]),
            StoryCase::display('At the left, the default, in the center and at the right: the label and the text together, an avatar with its text', fn () => [
                $this->display->value('At the left', 'Acme Loom'),
                $this->display->value('In the center', 'Acme Loom')->horizontalAlignment(HorizontalAlignment::Center),
                $this->display->value('At the right', 'Acme Loom')->horizontalAlignment(HorizontalAlignment::Right),
                $this->display->value('A long name, in the center', 'Ada Augusta King, Countess of Lovelace')->avatar(null)->weight(Weight::Bold)->horizontalAlignment(HorizontalAlignment::Center),
            ]),
            StoryCase::display('A value that is missing', fn () => [
                $this->display->value('Name', 'Ada Lovelace')->weight(Weight::Bold),
                $this->display->value('Phone', null),
                $this->display->value('Notes', ''),
                $this->display->value('Open issues', '12')->size(Size::Large)->color(Color::Warning),
            ]),
            StoryCase::display('Numbers with their label under them, in a grid: a colour, the center, and one missing', fn () => [
                $this->block->grid([
                    $this->display->value('Open pull requests', '4')->size(Size::ExtraLarge)->labelBelow()->horizontalAlignment(HorizontalAlignment::Center),
                    $this->display->value('Reviews asked of me', '2')->size(Size::ExtraLarge)->labelBelow()->color(Color::Warning)->horizontalAlignment(HorizontalAlignment::Center),
                    $this->display->value('Commits in 7 days', '17')->size(Size::ExtraLarge)->labelBelow()->horizontalAlignment(HorizontalAlignment::Center),
                    $this->display->value('Public repositories', null)->size(Size::ExtraLarge)->labelBelow()->horizontalAlignment(HorizontalAlignment::Center),
                ]),
            ]),
            StoryCase::display('A line across the values: with no space of its own, and with spacing(Size::Medium)', fn () => [
                $this->display->value('Name', 'Ada Lovelace')->weight(Weight::Bold),
                $this->display->separator(),
                $this->display->value('City', 'London'),
                $this->display->separator()->spacing(Size::Medium),
                $this->display->value('Phone', '+44 20 0000 0000'),
            ]),
            StoryCase::displaySkeleton('Numbers with their label under them, while they load', fn () => [
                $this->block->grid([
                    $this->display->value('Open pull requests', null)->size(Size::ExtraLarge)->labelBelow(),
                    $this->display->value('Reviews asked of me', null)->size(Size::ExtraLarge)->labelBelow(),
                ]),
            ]),
        ];
    }
}
