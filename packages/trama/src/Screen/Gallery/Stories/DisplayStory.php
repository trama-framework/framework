<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\LabelStyle;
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
    ) {}

    public function title(): string
    {
        return 'Display';
    }

    public function description(): string
    {
        return 'The pieces of one record, each with its label above it, or below it with label(\'...\', fn (LabelStyle $label) => $label->below()), for a number that reads first. A text is what the project already wrote; its size, its weight and the meaning of its colour can be said. The pieces may be laid out in grids, rows, stacks and sections; a display with a section draws no frame of its own, its sections are its cards. On a narrow screen everything stacks, in the written order.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('Each size', fn () => [
                $this->display->text('1,204')->size(Size::Small)->label('Small'),
                $this->display->text('1,204')->label('Medium, the default'),
                $this->display->text('1,204')->size(Size::Large)->label('Large'),
                $this->display->text('1,204')->size(Size::ExtraLarge)->label('Extra large'),
            ]),
            StoryCase::display('Each weight', fn () => [
                $this->display->text('Acme Loom')->label('Normal, the default'),
                $this->display->text('Acme Loom')->weight(Weight::Medium)->label('Medium'),
                $this->display->text('Acme Loom')->weight(Weight::Bold)->label('Bold'),
            ]),
            StoryCase::display('Each colour', fn () => [
                $this->display->text('Active')->label('Default'),
                $this->display->text('Archived')->color(Color::Muted)->label('Muted'),
                $this->display->text('Team plan')->color(Color::Primary)->label('Primary'),
                $this->display->text('Paid')->color(Color::Success)->label('Success'),
                $this->display->text('Due in 3 days')->color(Color::Warning)->label('Warning'),
                $this->display->text('Overdue')->color(Color::Danger)->label('Danger'),
                $this->display->text('In review')->color(Color::Info)->label('Info'),
            ]),
            StoryCase::display('Texts in a grid: a name with twice the room of the login', fn () => [
                $this->display->grid([
                    $this->display->text('Ada Augusta King, Countess of Lovelace')->size(Size::Large)->weight(Weight::Bold)->span(2, from: Screen::Medium)->label('Signed in as'),
                    $this->display->text('ada')->color(Color::Muted)->label('Login'),
                ])->columns(3, from: Screen::Medium),
                $this->display->text('1,204')->size(Size::ExtraLarge)->label('Followers'),
            ]),
            StoryCase::display('Texts in sections, side by side: the sections are the cards', fn () => [
                $this->display->grid([
                    $this->display->section([
                        $this->display->grid([
                            $this->display->text('Ada Lovelace')->size(Size::Large)->weight(Weight::Bold)->span(2, from: Screen::Small)->label('Signed in as'),
                            $this->display->text('ada')->color(Color::Muted)->label('Login'),
                        ])->columns(3, from: Screen::Small),
                    ])->title('Account')->span(2, from: Screen::Medium),
                    $this->display->section([
                        $this->display->text('12')->size(Size::ExtraLarge)->label('Public repositories'),
                        $this->display->text('1,204')->size(Size::ExtraLarge)->label('Followers'),
                        $this->display->text('38')->size(Size::ExtraLarge)->label('Following'),
                    ])->title('Numbers')->span(3, from: Screen::Medium),
                ])->columns(5, from: Screen::Medium),
            ]),
            StoryCase::display('A long name in a row with its avatar: the name breaks beside the avatar, never under it, and the row places the avatar at the top, in the middle or at the bottom', fn () => [
                $this->display->grid([
                    $this->display->row([$this->display->avatar(null, 'Ada Lovelace')->size(Size::Large), $this->display->text('Ada Augusta King, Countess of Lovelace')->size(Size::Large)->weight(Weight::Bold)->label('At the top')])->gap(Size::Small),
                    $this->display->row([$this->display->avatar(null, 'Ada Lovelace')->size(Size::Large), $this->display->text('Ada Augusta King, Countess of Lovelace')->size(Size::Large)->weight(Weight::Bold)->label('In the middle')])->gap(Size::Small)->verticalAlignment(VerticalAlignment::Center),
                    $this->display->row([$this->display->avatar(null, 'Ada Lovelace')->size(Size::Large), $this->display->text('Ada Augusta King, Countess of Lovelace')->size(Size::Large)->weight(Weight::Bold)->label('At the bottom')])->gap(Size::Small)->verticalAlignment(VerticalAlignment::Bottom),
                ])->columns(3, from: Screen::Medium),
            ]),
            StoryCase::display('At the left, the default, in the center and at the right: a stack places its texts, and their labels align with them', fn () => [
                $this->display->stack([$this->display->text('Acme Loom')->label('At the left')]),
                $this->display->stack([$this->display->text('Acme Loom')->label('In the center')])->horizontalAlignment(HorizontalAlignment::Center),
                $this->display->stack([$this->display->text('Acme Loom')->label('At the right')])->horizontalAlignment(HorizontalAlignment::Right),
            ]),
            StoryCase::display('A text aligns its own lines, and overrides the alignment it inherits: in the center in a stack at the left, at the right in a stack in the center', fn () => [
                $this->display->stack([
                    $this->display->text('The shuttle jams on a long thread when the loom runs for hours, and the warp slips on long runs; the north workshop oils it every morning, and the south one only when it squeaks, so the cloth of the two is never quite the same.')->horizontalAlignment(HorizontalAlignment::Center)->label('Centered, line by line'),
                ]),
                $this->display->stack([
                    $this->display->text('1,204')->size(Size::Large)->horizontalAlignment(HorizontalAlignment::Right)->label('At the right'),
                    $this->display->code('make check')->horizontalAlignment(HorizontalAlignment::Right)->label('Code at the right'),
                ])->horizontalAlignment(HorizontalAlignment::Center),
            ]),
            StoryCase::display('A text that is missing', fn () => [
                $this->display->text('Ada Lovelace')->weight(Weight::Bold)->label('Name'),
                $this->display->text(null)->label('Phone'),
                $this->display->text('')->label('Notes'),
                $this->display->text('12')->size(Size::Large)->color(Color::Warning)->label('Open issues'),
            ]),
            StoryCase::display('Numbers with their label under them, in a grid: a colour, the center, and one missing', fn () => [
                $this->display->grid([
                    $this->display->text('4')->size(Size::ExtraLarge)->label('Open pull requests', fn (LabelStyle $label) => $label->below()),
                    $this->display->text('2')->size(Size::ExtraLarge)->color(Color::Warning)->label('Reviews asked of me', fn (LabelStyle $label) => $label->below()),
                    $this->display->text('17')->size(Size::ExtraLarge)->label('Commits in 7 days', fn (LabelStyle $label) => $label->below()),
                    $this->display->text(null)->size(Size::ExtraLarge)->label('Public repositories', fn (LabelStyle $label) => $label->below()),
                ])->columns(4, from: Screen::Medium)->horizontalAlignment(HorizontalAlignment::Center),
            ]),
            StoryCase::display('A line across the texts: with no space of its own, and with spacing(Size::Medium)', fn () => [
                $this->display->text('Ada Lovelace')->weight(Weight::Bold)->label('Name'),
                $this->display->separator(),
                $this->display->text('London')->label('City'),
                $this->display->separator()->spacing(Size::Medium),
                $this->display->text('+44 20 0000 0000')->label('Phone'),
            ]),
            StoryCase::displaySkeleton('Numbers with their label under them, while they load', fn () => [
                $this->display->grid([
                    $this->display->text(null)->size(Size::ExtraLarge)->label('Open pull requests', fn (LabelStyle $label) => $label->below()),
                    $this->display->text(null)->size(Size::ExtraLarge)->label('Reviews asked of me', fn (LabelStyle $label) => $label->below()),
                ])->columns(2, from: Screen::Medium),
            ]),
        ];
    }
}
