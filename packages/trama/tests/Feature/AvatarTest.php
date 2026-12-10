<?php

declare(strict_types=1);

use Trama\Data\SortDirection;
use Trama\Screen\Avatar;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Shape;
use Trama\Screen\Size;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\TableRenderer;

/*
 * An avatar: a picture before a text, at its size, on a value of a display
 * and in a text column. With no picture, or one that does not load, the
 * initials of the text; with Shape::None and no picture, nothing. Trama keeps
 * no picture and fetches none.
 */

/**
 * The avatars drawn, in order: the class of the shape, the initials and the address of the picture.
 *
 * @return list<array{string, ?string, ?string}>
 */
function avatarsDrawn(string $html): array
{
    preg_match_all('#<span class="trama-avatar trama-avatar-([a-z]+)" aria-hidden="true">(?:<span class="trama-avatar-initials">([^<]*)</span>)?(?:<img src="([^"]*)")?#', $html, $found, PREG_SET_ORDER);

    return array_map(static fn (array $one): array => [$one[1], ($one[2] ?? '') === '' ? null : $one[2], isset($one[3]) ? html_entity_decode($one[3]) : null], $found);
}

function aTableOf(array $columns, array $rows): string
{
    return app(TableRenderer::class)->render(
        columns: $columns,
        rows: $rows,
        sortedBy: null,
        sortDirection: SortDirection::Ascending,
        sortMethod: null,
        emptyState: new EmptyStateViewData('Nothing', null),
    )->render();
}

it('takes the initials of the first two words of the text, in capitals, whatever divides them', function (string $text, string $initials): void {
    expect(Avatar::of(null, Shape::Circle, $text)?->initials)->toBe($initials);
})->with([
    ['Ada Lovelace', 'AL'],
    ['acme-ana', 'AA'],
    ['acme', 'A'],
    ['Ada King Lovelace', 'AK'],
    ['élan vital', 'ÉV'],
    ['acme/loom', 'AL'],
]);

it('draws nothing with no picture and no initials, and nothing with Shape::None and no picture', function (): void {
    expect(Avatar::of(null, Shape::Circle, ''))->toBeNull()
        ->and(Avatar::of('', Shape::Rounded, '  '))->toBeNull()
        ->and(Avatar::of(null, Shape::None, 'Ada Lovelace'))->toBeNull()
        ->and(Avatar::of('https://pictures.example.com/ada.png', Shape::None, 'Ada Lovelace')?->toHtml())
        ->toBe('<span class="trama-avatar trama-avatar-none" aria-hidden="true"><img src="https://pictures.example.com/ada.png" alt="" loading="lazy" x-data x-init="$el.complete && $el.naturalWidth === 0 && $el.remove()" x-on:error="$el.remove()"></span>');
});

it('draws the picture over the initials, hidden from a screen reader, and takes it away when it does not load', function (): void {
    expect(Avatar::of('https://pictures.example.com/a.png?size=40&x="1"', Shape::Circle, 'Ada Lovelace')?->toHtml())
        ->toBe('<span class="trama-avatar trama-avatar-circle" aria-hidden="true"><span class="trama-avatar-initials">AL</span><img src="https://pictures.example.com/a.png?size=40&amp;x=&quot;1&quot;" alt="" loading="lazy" x-data x-init="$el.complete && $el.naturalWidth === 0 && $el.remove()" x-on:error="$el.remove()"></span>');
});

it('draws the avatar of a value of a display before its text, in each shape, Circle by default', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([
        $display->value('Person', 'Ada Lovelace')->avatar('https://pictures.example.com/ada.png')->size(Size::Large),
        $display->value('Organisation', 'Acme')->avatar(null, Shape::Rounded),
        $display->value('Team', 'Loom makers')->avatar('https://pictures.example.com/team.png', Shape::Square),
        $display->value('Logo', 'Acme')->avatar(null, Shape::None),
        $display->value('Plain', 'No avatar'),
    ])->render();

    expect(avatarsDrawn($html))->toBe([
        ['circle', 'AL', 'https://pictures.example.com/ada.png'],
        ['rounded', 'A', null],
        ['square', 'LM', 'https://pictures.example.com/team.png'],
    ])
        ->and($html)->toMatch('#<dd class="trama-display-text trama-display-size-large[^"]* trama-with-avatar"><span class="trama-avatar trama-avatar-circle" aria-hidden="true">.*?</span><span class="trama-with-avatar-text">Ada Lovelace</span></dd>#')
        ->toMatch('#<dt class="trama-display-label">Logo</dt>\s*<dd class="[^"]*">Acme</dd>#')
        ->toMatch('#<dt class="trama-display-label">Plain</dt>\s*<dd class="[^"]*">No avatar</dd>#');
});

it('draws no avatar in the skeleton of a display: the grey bar stands for all of it', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->skeleton([$display->value('Person', null)->avatar('https://pictures.example.com/ada.png')], 'Loading')->render();

    expect($html)->not->toContain('trama-avatar')->toContain('trama-skeleton-bar');
});

it('draws the avatar of each row of a text column, from a property of the row, with the shape the function gives each row', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf(
        [$column->text('owner')->avatar('picture', fn (array $row): Shape => $row['organisation'] ? Shape::Rounded : Shape::Circle), $column->text('name')],
        [
            ['id' => '1', 'owner' => 'acme', 'picture' => 'https://pictures.example.com/acme.png', 'organisation' => true, 'name' => 'loom'],
            ['id' => '2', 'owner' => 'acme-ana', 'picture' => null, 'organisation' => false, 'name' => 'notes'],
        ],
    );

    expect(avatarsDrawn($html))->toBe([
        ['rounded', 'A', 'https://pictures.example.com/acme.png'],
        ['circle', 'AA', null],
    ])
        ->and($html)->toContain('aria-hidden="true"><span class="trama-avatar-initials">AA</span></span><span class="trama-with-avatar-text">acme-ana</span></div>');
});

it('takes one shape for every row, Circle by default, and reaches a nested property for the picture', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf(
        [$column->text('name')->avatar('owner.picture'), $column->text('team')->avatar('owner.picture', Shape::Square)],
        [['id' => '1', 'name' => 'Ada Lovelace', 'team' => 'Looms', 'owner' => ['picture' => 'https://pictures.example.com/ada.png']]],
    );

    expect(array_column(avatarsDrawn($html), 0))->toBe(['circle', 'square']);
});

it('refuses a function of the shape that answers something that is not a shape, naming the column', function (): void {
    $column = new ColumnFactory;

    expect(fn () => aTableOf([$column->text('owner')->avatar('picture', fn (array $row): string => 'round')], [['id' => '1', 'owner' => 'acme', 'picture' => null]]))
        ->toThrow(LogicException::class, 'The column [owner] has an avatar whose function answered something that is not a Shape: a string.');
});

it('draws a text column with no avatar as before, with nothing more', function (): void {
    $column = new ColumnFactory;

    expect(aTableOf([$column->text('name')], [['id' => '1', 'name' => 'Ada']]))->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm">Ada</div>');
});
