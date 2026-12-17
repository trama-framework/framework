<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Carbon\CarbonImmutable;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Size;
use Trama\Screen\Table\ColumnFactory;

/**
 * @internal
 */
final class RelativeDateStory extends Story
{
    public function __construct(
        private DisplayFactory $display,
        private ColumnFactory $column,
    ) {}

    public function title(): string
    {
        return 'Relative date';
    }

    public function description(): string
    {
        return 'A date written from now, in the language of the application: "5 hours ago", "2 days from now", and a day as "yesterday". The whole date is on the pointer, and is read by a screen reader. It is worked out when the page is drawn, and does not change while the page is open. relative() of the pieces and the columns of a date and of a date and time.';
    }

    public function cases(): array
    {
        // Written from the moment the story is drawn, so the picture of the story is the same every day.
        $now = CarbonImmutable::now();

        return [
            StoryCase::display('A date and time and a day, written from now, under their labels', fn () => [
                $this->display->row([
                    $this->display->dateTime($now->subHours(5)->toDateTimeImmutable())->relative()->label('Updated'),
                    $this->display->dateTime($now->addDays(2)->addMinute()->toDateTimeImmutable())->relative()->label('Due'),
                    $this->display->date($now->subDay()->toDateTimeImmutable())->relative()->label('Opened'),
                ])->gap(Size::ExtraLarge),
            ]),
            StoryCase::display('A date drawn as a text is: muted, beside a text', fn () => [
                $this->display->row([
                    $this->display->text('Ana opened this issue'),
                    $this->display->dateTime($now->subDays(3)->toDateTimeImmutable())->relative()->color(Color::Muted),
                ]),
            ]),
            StoryCase::table(
                'A column of dates and times, each written from now',
                fn () => [
                    $this->column->text('name')->label('Loom'),
                    $this->column->dateTime('serviced')->relative()->label('Serviced'),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Jacquard', 'serviced' => $now->subMinutes(20)->toDateTimeImmutable()],
                    ['id' => 2, 'name' => 'Wide warp', 'serviced' => $now->subMonths(2)->toDateTimeImmutable()],
                    ['id' => 3, 'name' => 'Retired', 'serviced' => null],
                ],
            ),
        ];
    }
}
