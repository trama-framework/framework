<?php

declare(strict_types=1);

use Trama\Data\Ref;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Piece\DatePiece;
use Trama\Screen\Piece\DateText;
use Trama\Screen\Piece\PieceFactory;
use Trama\Screen\Piece\TextPiece;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;

/*
 * A piece for each type of value of PHP, beside text(): number(), boolean(),
 * date(), dateTime() and ref(). The same in a display, in a cell and on a
 * page, each with the rule of its type, written once. And how a date is
 * written: by the language of the application, or by two variables of the
 * environment.
 */

const MISSING_TEXT = '<span class="trama-display-color-muted"><span aria-hidden="true">-</span><span class="fi-sr-only">None</span></span>';

afterEach(function (): void {
    unset($_ENV[DateText::DAY_FORMAT], $_ENV[DateText::DAY_AND_HOUR_FORMAT]);
});

dataset('places', [
    'a display' => [fn (): PieceFactory => new DisplayFactory],
    'a cell' => [fn (): PieceFactory => new CellFactory],
    'a page' => [fn (): PieceFactory => new BlockFactory],
]);

it('writes a number as PHP writes it, in every place', function (Closure $factory): void {
    $piece = $factory();

    expect($piece->number(2409)->draw())->toBe('2409')
        ->and($piece->number(0.5)->draw())->toBe('0.5')
        ->and($piece->number(2409.0)->draw())->toBe('2409')
        ->and($piece->number(-12)->draw())->toBe('-12')
        ->and($piece->number(0)->draw())->toBe('0');
})->with('places');

it('writes a boolean as true or false, in every place', function (Closure $factory): void {
    expect($factory()->boolean(true)->draw())->toBe('true')
        ->and($factory()->boolean(false)->draw())->toBe('false');
})->with('places');

it('writes a reference by its label, escaped, in every place', function (Closure $factory): void {
    expect($factory()->ref(new Ref('7', 'Acme & Sons'))->draw())->toBe('Acme &amp; Sons');
})->with('places');

it('writes the day of a date, and its day and its hour, as the language of the application writes them', function (Closure $factory): void {
    $created = new DateTimeImmutable('2026-12-14 07:45', new DateTimeZone('America/Sao_Paulo'));

    expect($factory()->date($created)->draw())->toBe('Dec 14, 2026')
        // The space before AM is the one the version of ICU of the server writes.
        ->and($factory()->dateTime($created)->draw())->toMatch('/^Dec 14, 2026, 7:45[\s\x{202F}]AM$/u');

    app()->setLocale('pt_BR');

    expect($factory()->date($created)->draw())->toBe('14 de dez. de 2026')
        ->and($factory()->dateTime($created)->draw())->toMatch('/^14 de dez\. de 2026,? 07:45$/u');
})->with('places');

it('draws what an absent value draws for each type: a short dash, muted, with words for a screen reader', function (Closure $factory): void {
    $piece = $factory();

    expect($piece->number(null)->draw())->toBe(MISSING_TEXT)
        ->and($piece->boolean(null)->draw())->toBe(MISSING_TEXT)
        ->and($piece->date(null)->draw())->toBe(MISSING_TEXT)
        ->and($piece->dateTime(null)->draw())->toBe(MISSING_TEXT)
        ->and($piece->ref(null)->draw())->toBe(MISSING_TEXT)
        ->and($piece->text(null)->draw())->toBe(MISSING_TEXT);
})->with('places');

it('gives the piece of each type what a text has: its label, its size and its colour', function (): void {
    $display = new DisplayFactory;

    expect($display->number(12))->toBeInstanceOf(TextPiece::class)
        ->and($display->boolean(true))->toBeInstanceOf(TextPiece::class)
        // A date is drawn as a text is, and may be written relative to now.
        ->and($display->date(null))->toBeInstanceOf(DatePiece::class)
        ->and($display->dateTime(null))->toBeInstanceOf(DatePiece::class)
        ->and($display->ref(null))->toBeInstanceOf(TextPiece::class);

    $html = app(DisplayRenderer::class)->render([$display->number(1204)->size(Size::ExtraLarge)->color(Color::Warning)->label('Followers')])->render();

    expect($html)->toContain('Followers')->toContain('1204')->toContain('trama-display-color-warning');
});

it('has no function on a piece: each takes its value and nothing else', function (string $method): void {
    expect(new ReflectionMethod(PieceFactory::class, $method)->getNumberOfParameters())->toBe(1);
})->with(['text', 'number', 'boolean', 'date', 'dateTime', 'ref']);

it('accepts in each piece its type or null, and nothing else', function (string $method, string $type): void {
    expect((string) new ReflectionMethod(PieceFactory::class, $method)->getParameters()[0]->getType())->toBe($type);
})->with([
    ['text', '?string'],
    ['number', 'int|float|null'],
    ['boolean', '?bool'],
    ['date', '?DateTimeImmutable'],
    ['dateTime', '?DateTimeImmutable'],
    ['ref', '?Trama\Data\Ref'],
]);

// A date: its format, and the hour it shows

it('writes a date with the letters the environment says, in the place of the format of the language', function (): void {
    $_ENV[DateText::DAY_FORMAT] = 'd/m/Y';
    $_ENV[DateText::DAY_AND_HOUR_FORMAT] = 'd/m/Y H:i';
    $display = new DisplayFactory;
    $created = new DateTimeImmutable('2026-12-14 07:45');

    expect($display->date($created)->draw())->toBe('14/12/2026')
        ->and($display->dateTime($created)->draw())->toBe('14/12/2026 07:45');
});

it('reads each of the two variables for its own piece: one written leaves the other to the language', function (): void {
    $_ENV[DateText::DAY_FORMAT] = 'Y.m.d';
    $display = new DisplayFactory;
    $created = new DateTimeImmutable('2026-12-14 07:45');

    expect($display->date($created)->draw())->toBe('2026.12.14')
        ->and($display->dateTime($created)->draw())->toStartWith('Dec 14, 2026, 7:45');
});

it('draws the day of an instant with date(), and midnight for a day with dateTime(), with no error', function (): void {
    $_ENV[DateText::DAY_AND_HOUR_FORMAT] = 'Y-m-d H:i';
    $display = new DisplayFactory;

    expect($display->date(new DateTimeImmutable('2026-12-14 23:59:59'))->draw())->toBe('Dec 14, 2026')
        ->and($display->dateTime(new DateTimeImmutable('2026-12-14'))->draw())->toBe('2026-12-14 00:00');
});

it('draws a date in the offset the date has, converting nothing: a day late in the evening of another offset stays that day', function (string $written, string $day, string $hour): void {
    $_ENV[DateText::DAY_AND_HOUR_FORMAT] = 'Y-m-d H:i';
    $display = new DisplayFactory;

    expect($display->date(new DateTimeImmutable($written))->draw())->toBe($day)
        ->and($display->dateTime(new DateTimeImmutable($written))->draw())->toBe($hour);
})->with([
    'an offset behind' => ['2026-12-14T23:30:00-03:00', 'Dec 14, 2026', '2026-12-14 23:30'],
    'an offset ahead' => ['2026-12-14T00:30:00+09:00', 'Dec 14, 2026', '2026-12-14 00:30'],
    'written Z' => ['2026-12-14T23:30:00Z', 'Dec 14, 2026', '2026-12-14 23:30'],
]);
