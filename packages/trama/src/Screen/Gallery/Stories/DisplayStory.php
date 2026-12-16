<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use DateTimeImmutable;
use Trama\Data\Ref;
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
        return 'The pieces of one record. A display only brings its record: it draws no frame and arranges nothing, and what it holds stands one under the other. A section gives the box, with a title when it wants, and the columns: columns() says how many, on every screen or from a screen, and each item how many it takes with span(). A row puts its items side by side and a stack one under the other, with no box, straight in the display or inside a section. A display has no grid. A piece has its label above it, or below it with label(\'...\', fn (LabelStyle $label) => $label->below()), for a number that reads first. A text is what the project already wrote; its size, its weight and the meaning of its colour can be said. A number, a boolean, a date and a reference each have the piece of their type, drawn as a text.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('With no section: no frame, and its pieces one under the other', fn () => [
                $this->display->text('Ada Lovelace')->size(Size::Large)->weight(Weight::Bold)->label('Signed in as'),
                $this->display->text('ada')->color(Color::Muted)->label('Login'),
                $this->display->text('1,204')->label('Followers'),
            ]),
            StoryCase::display('In a section: the section is the box, its pieces one under the other', fn () => [
                $this->display->section([
                    $this->display->text('Ada Lovelace')->size(Size::Large)->weight(Weight::Bold)->label('Signed in as'),
                    $this->display->text('ada')->color(Color::Muted)->label('Login'),
                ])->title('Account'),
            ]),
            StoryCase::display('A section with columns: a name with twice the room of the login, from Screen::Medium, and a text straight in the display under it', fn () => [
                $this->display->section([
                    $this->display->text('Ada Augusta King, Countess of Lovelace')->size(Size::Large)->weight(Weight::Bold)->span(2, from: Screen::Medium)->label('Signed in as'),
                    $this->display->text('ada')->color(Color::Muted)->label('Login'),
                ])->columns(3, from: Screen::Medium),
                $this->display->text('1,204')->size(Size::ExtraLarge)->label('Followers'),
            ]),
            StoryCase::display('Two sections, one under the other: each is a box, with its own columns', fn () => [
                $this->display->section([
                    $this->display->text('Ada Lovelace')->size(Size::Large)->weight(Weight::Bold)->span(2, from: Screen::Small)->label('Signed in as'),
                    $this->display->text('ada')->color(Color::Muted)->label('Login'),
                ])->columns(3, from: Screen::Small)->title('Account'),
                $this->display->section([
                    $this->display->text('12')->size(Size::ExtraLarge)->label('Public repositories'),
                    $this->display->text('1,204')->size(Size::ExtraLarge)->label('Followers'),
                    $this->display->text('38')->size(Size::ExtraLarge)->label('Following'),
                ])->columns(3, from: Screen::Small)->title('Numbers'),
            ]),
            StoryCase::display('A row and a stack straight in a display, with no box, and a section that holds a row that wraps', fn () => [
                $this->display->row([
                    $this->display->avatar(null, 'Ada Lovelace')->size(Size::Large),
                    $this->display->stack([
                        $this->display->text('Ada Lovelace')->size(Size::Large)->weight(Weight::Bold),
                        $this->display->text('ada@acme.example')->color(Color::Muted),
                    ])->gap(Size::Small),
                ])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Medium),
                $this->display->section([
                    $this->display->text('#1042')->label('Number'),
                    $this->display->text('€ 1,204.00')->label('Total'),
                    $this->display->text('12 Loom Street, Lisbon')->span(2, from: Screen::Medium)->label('Address'),
                    $this->display->row([
                        $this->display->badge('Paid', Color::Success),
                        $this->display->badge('Web', Color::Info),
                    ])->wrap()->gap(Size::Small),
                ])->columns(4, from: Screen::Medium)->title('Order'),
            ]),
            StoryCase::display('Each size', fn () => [
                $this->display->section([
                    $this->display->text('1,204')->size(Size::Small)->label('Small'),
                    $this->display->text('1,204')->label('Medium, the default'),
                    $this->display->text('1,204')->size(Size::Large)->label('Large'),
                    $this->display->text('1,204')->size(Size::ExtraLarge)->label('Extra large'),
                ])->columns(4, from: Screen::Medium),
            ]),
            StoryCase::display('Each weight', fn () => [
                $this->display->section([
                    $this->display->text('Acme Loom')->label('Normal, the default'),
                    $this->display->text('Acme Loom')->weight(Weight::Medium)->label('Medium'),
                    $this->display->text('Acme Loom')->weight(Weight::Bold)->label('Bold'),
                ])->columns(3, from: Screen::Medium),
            ]),
            StoryCase::display('Each colour', fn () => [
                $this->display->section([
                    $this->display->text('Active')->label('Default'),
                    $this->display->text('Archived')->color(Color::Muted)->label('Muted'),
                    $this->display->text('Team plan')->color(Color::Primary)->label('Primary'),
                    $this->display->text('Paid')->color(Color::Success)->label('Success'),
                    $this->display->text('Due in 3 days')->color(Color::Warning)->label('Warning'),
                    $this->display->text('Overdue')->color(Color::Danger)->label('Danger'),
                    $this->display->text('In review')->color(Color::Info)->label('Info'),
                ])->columns(4, from: Screen::Medium),
            ]),
            StoryCase::display('A long name in a row with its avatar: the name breaks beside the avatar, never under it, and the row places the avatar at the top, in the middle or at the bottom', fn () => [
                $this->display->section([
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
                $this->display->section([
                    $this->display->text('Ada Lovelace')->weight(Weight::Bold)->label('Name'),
                    $this->display->text(null)->label('Phone'),
                    $this->display->text('')->label('Notes'),
                    $this->display->text('12')->size(Size::Large)->color(Color::Warning)->label('Open issues'),
                ])->columns(4, from: Screen::Medium),
            ]),
            StoryCase::display('A piece of each type of value, as its type writes it: a number, true or false, a day, a day and its hour, a reference, beside a text; and each with no value, a short dash', fn () => [
                $this->display->section([
                    $this->display->text('A-1042')->label('Number'),
                    $this->display->number(2409.5)->label('Total'),
                    $this->display->boolean(true)->label('Paid'),
                    $this->display->date(new DateTimeImmutable('2026-12-14'))->label('Due'),
                    $this->display->dateTime(new DateTimeImmutable('2026-11-30 07:45'))->label('Created'),
                    $this->display->ref(new Ref('7', 'Acme Ltd'))->label('Customer'),
                ])->columns(3, from: Screen::Medium)->title('With a value'),
                $this->display->section([
                    $this->display->text(null)->label('Number'),
                    $this->display->number(null)->label('Total'),
                    $this->display->boolean(null)->label('Paid'),
                    $this->display->date(null)->label('Due'),
                    $this->display->dateTime(null)->label('Created'),
                    $this->display->ref(null)->label('Customer'),
                ])->columns(3, from: Screen::Medium)->title('With none'),
                $this->display->section([
                    $this->display->number(1204)->size(Size::ExtraLarge)->color(Color::Warning)->label('A number has the size, the colour and the weight of a text', fn (LabelStyle $label) => $label->below()),
                    $this->display->text(number_format(2409.5, 2))->size(Size::ExtraLarge)->label('Another way to write a value is a text', fn (LabelStyle $label) => $label->below()),
                ])->columns(2, from: Screen::Medium)->horizontalAlignment(HorizontalAlignment::Center),
            ]),
            StoryCase::display('Numbers with their label under them, in a section with columns: a colour, the center, and one missing', fn () => [
                $this->display->section([
                    $this->display->text('4')->size(Size::ExtraLarge)->label('Open pull requests', fn (LabelStyle $label) => $label->below()),
                    $this->display->text('2')->size(Size::ExtraLarge)->color(Color::Warning)->label('Reviews asked of me', fn (LabelStyle $label) => $label->below()),
                    $this->display->text('17')->size(Size::ExtraLarge)->label('Commits in 7 days', fn (LabelStyle $label) => $label->below()),
                    $this->display->text(null)->size(Size::ExtraLarge)->label('Public repositories', fn (LabelStyle $label) => $label->below()),
                ])->columns(4, from: Screen::Medium)->horizontalAlignment(HorizontalAlignment::Center),
            ]),
            StoryCase::display('A line across the texts: with no space of its own, and with spacing(Size::Medium)', fn () => [
                $this->display->section([
                    $this->display->text('Ada Lovelace')->weight(Weight::Bold)->label('Name'),
                    $this->display->separator(),
                    $this->display->text('London')->label('City'),
                    $this->display->separator()->spacing(Size::Medium),
                    $this->display->text('+44 20 0000 0000')->label('Phone'),
                ]),
            ]),
            StoryCase::displaySkeleton('Numbers with their label under them, while they load', fn () => [
                $this->display->section([
                    $this->display->text(null)->size(Size::ExtraLarge)->label('Open pull requests', fn (LabelStyle $label) => $label->below()),
                    $this->display->text(null)->size(Size::ExtraLarge)->label('Reviews asked of me', fn (LabelStyle $label) => $label->below()),
                ])->columns(2, from: Screen::Medium),
            ]),
        ];
    }
}
