<?php

declare(strict_types=1);

use Trama\Data\Payload;
use Trama\Screen\Table\ColumnFactory;
use Trama\Tests\Fixtures\Dates\InSaoPaulo;

uses(InSaoPaulo::class);

/*
 * The time zone a date is shown in is the one of the application: Laravel
 * gives PHP the one of config('app.timezone') when it starts, and the test
 * bench does the same for the application of these tests. The reader of a
 * payload answers an instant in it, so a column, its function and a display
 * show the same hour.
 */

afterEach(function (): void {
    date_default_timezone_set('UTC');
});

it('answers an instant in the time zone of the application', function (): void {
    expect(date_default_timezone_get())->toBe('America/Sao_Paulo');

    $created = (new Payload(['createdAt' => '2026-12-14T10:45:00Z']))->dateTime('createdAt');

    expect($created->format('Y-m-d H:i P'))->toBe('2026-12-14 07:45 -03:00');
});

it('shows the same hour in a column with no function and in one with a function', function (): void {
    $column = new ColumnFactory;
    $row = ['id' => '1', 'createdAt' => (new Payload(['createdAt' => '2026-12-14T01:30:00Z']))->dateTime('createdAt')];

    $html = aTableOf([
        $column->dateTime('createdAt'),
        $column->dateTime('createdAt', fn (array $row): string => $row['createdAt']->format('Y-m-d H:i')),
        $column->date('createdAt'),
    ], [$row]);

    // Half past one in the morning in UTC is the evening of the day before in São Paulo.
    expect($html)->toMatch('/Dec 13, 2026, 10:30[\s\x{202F}]PM/u')
        ->toContain('2026-12-13 22:30')
        ->toContain('>Dec 13, 2026<');
});
