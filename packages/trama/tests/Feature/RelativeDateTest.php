<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Piece\PieceFactory;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;

/*
 * A date written relative to now: relative() of the pieces and the columns
 * of a date and of a date and time. Written by Carbon in the language of the
 * application, at the moment it is drawn, with the whole date in a time
 * element, on the pointer and for a screen reader.
 */

beforeEach(function (): void {
    CarbonImmutable::setTestNow(new CarbonImmutable('2026-12-17 10:00', 'UTC'));
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
    app()->setLocale('en');
});

dataset('places of a date', [
    'a display' => [fn (): PieceFactory => new DisplayFactory],
    'a cell' => [fn (): PieceFactory => new CellFactory],
    'a page' => [fn (): PieceFactory => new BlockFactory],
]);

it('writes a date and time from now, the whole date in a time element on the pointer and for a screen reader', function (Closure $factory): void {
    $html = $factory()->dateTime(new DateTimeImmutable('2026-12-16 09:30', new DateTimeZone('UTC')))->relative()->draw();

    expect($html)->toMatch('#^<time datetime="2026-12-16T09:30:00\+00:00" title="Dec 16, 2026, 9:30[\s\x{202F}]AM">1 day ago<span class="fi-sr-only">, Dec 16, 2026, 9:30[\s\x{202F}]AM</span></time>$#u');
})->with('places of a date');

it('writes a day from today, in days, in the time zone of the application', function (string $day, string $written): void {
    $html = new DisplayFactory()->date(new DateTimeImmutable($day, new DateTimeZone('UTC')))->relative()->draw();

    expect($html)->toStartWith('<time datetime="'.substr($day, 0, 10).'" title="')
        ->toContain(">{$written}<span class=\"fi-sr-only\">");
})->with([
    'today' => ['2026-12-17', 'today'],
    'yesterday' => ['2026-12-16', 'yesterday'],
    'tomorrow' => ['2026-12-18', 'tomorrow'],
    'days ago' => ['2026-12-14', '3 days ago'],
    'an hour of a day before, which is still that day' => ['2026-12-16 23:59', 'yesterday'],
]);

it('writes it in the language of the application', function (): void {
    app()->setLocale('pt_BR');
    $display = new DisplayFactory;

    expect($display->dateTime(new DateTimeImmutable('2026-12-17 05:00', new DateTimeZone('UTC')))->relative()->draw())->toContain('>há 5 horas<')
        ->and($display->date(new DateTimeImmutable('2026-12-16', new DateTimeZone('UTC')))->relative()->draw())->toContain('>ontem<')
        ->and($display->dateTime(new DateTimeImmutable('2026-12-17 10:00', new DateTimeZone('UTC')))->relative()->draw())->toContain('>agora<');
});

it('works it out when it is drawn, not when it is written', function (): void {
    $piece = new DisplayFactory()->dateTime(new DateTimeImmutable('2026-12-17 09:00', new DateTimeZone('UTC')))->relative();

    expect($piece->draw())->toContain('>1 hour ago<');

    CarbonImmutable::setTestNow(new CarbonImmutable('2026-12-17 13:00', 'UTC'));

    expect($piece->draw())->toContain('>4 hours ago<');
});

it('keeps what a text has: its label, its size, and a dash when the date is missing', function (): void {
    $display = new DisplayFactory;

    expect($display->dateTime(new DateTimeImmutable('2026-12-16 10:00', new DateTimeZone('UTC')))->relative()->size(Size::Large)->label('Updated')->draw())
        ->toContain('<dt class="trama-display-label">Updated</dt>', 'trama-display-size-', '>1 day ago<')
        ->and($display->dateTime(null)->relative()->draw())->toBe('<span class="trama-display-color-muted"><span aria-hidden="true">-</span><span class="fi-sr-only">None</span></span>');
});

it('draws a date that is not relative as before, with no time element', function (): void {
    expect(new DisplayFactory()->date(new DateTimeImmutable('2026-12-16', new DateTimeZone('UTC')))->draw())->toBe('Dec 16, 2026');
});

it('writes the cells of a column of dates from now, each when the cell is drawn', function (): void {
    $column = new ColumnFactory;

    expect($column->dateTime('updatedAt')->relative()->viewData(new DateTimeImmutable('2026-12-15 10:00', new DateTimeZone('UTC')))->content->toHtml())
        ->toContain('<time datetime="2026-12-15T10:00:00+00:00"', '>2 days ago<')
        ->and($column->date('dueOn')->relative()->viewData(new DateTimeImmutable('2026-12-18', new DateTimeZone('UTC')))->content->toHtml())
        ->toContain('<time datetime="2026-12-18"', '>tomorrow<')
        ->and($column->dateTime('updatedAt')->viewData(new DateTimeImmutable('2026-12-15 10:00', new DateTimeZone('UTC')))->content->toHtml())
        ->not->toContain('<time');
});

it('lets the function of a column win over relative(), as it wins over the format', function (): void {
    $cell = new ColumnFactory()->dateTime('updatedAt', fn (array $row): string => 'Some time ago')->relative()->cellOf(['updatedAt' => new DateTimeImmutable('2026-12-15 10:00', new DateTimeZone('UTC'))]);

    expect($cell->content->toHtml())->toBe('Some time ago');
});

it('returns a copy, and leaves the piece and the column it was asked of as they were', function (): void {
    $piece = new DisplayFactory()->dateTime(new DateTimeImmutable('2026-12-16 10:00', new DateTimeZone('UTC')));
    $piece->relative();

    expect($piece->draw())->not->toContain('<time');
});
