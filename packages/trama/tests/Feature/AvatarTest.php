<?php

declare(strict_types=1);

use Trama\Data\SortDirection;
use Trama\Screen\Avatar;
use Trama\Screen\ByScreen;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Shape;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\TableRenderer;

/*
 * An avatar: the small picture of a person or of an organisation, a piece of
 * every place. With no picture, or one that does not load, the initials of
 * its name; with Shape::None and no picture, nothing. Trama keeps no picture
 * and fetches none.
 */

/**
 * The avatars drawn, in order: the class of the shape, the initials and the address of the picture.
 *
 * @return list<array{string, ?string, ?string}>
 */
function avatarsDrawn(string $html): array
{
    preg_match_all('#<span class="trama-avatar trama-shape-([a-z]+)" aria-hidden="true">(?:<span class="trama-avatar-initials">([^<]*)</span>)?(?:<img class="trama-loading" src="([^"]*)")?#', $html, $found, PREG_SET_ORDER);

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
    expect(Avatar::of(null, new ByScreen(Shape::Circle), $text, new ByScreen(null))?->initials)->toBe($initials);
})->with([
    ['Ada Lovelace', 'AL'],
    ['acme-ana', 'AA'],
    ['acme', 'A'],
    ['Ada King Lovelace', 'AK'],
    ['élan vital', 'ÉV'],
    ['acme/loom', 'AL'],
]);

it('draws nothing with no picture and no initials, and nothing with Shape::None and no picture', function (): void {
    expect(Avatar::of(null, new ByScreen(Shape::Circle), '', new ByScreen(null)))->toBeNull()
        ->and(Avatar::of('', new ByScreen(Shape::Rounded), '  ', new ByScreen(null)))->toBeNull()
        ->and(Avatar::of(null, new ByScreen(Shape::None), 'Ada Lovelace', new ByScreen(null)))->toBeNull()
        ->and(Avatar::of('https://pictures.example.com/ada.png', new ByScreen(Shape::None), 'Ada Lovelace', new ByScreen(null))?->toHtml())
        ->toBe('<span class="trama-avatar trama-shape-none" aria-hidden="true"><img class="trama-loading" src="https://pictures.example.com/ada.png" alt="" loading="lazy" x-data x-init="$el.complete && $el.naturalWidth === 0 && $el.remove()" x-on:error="$el.remove()"></span>');
});

it('draws the picture over the initials, hidden from a screen reader, and takes it away when it does not load', function (): void {
    expect(Avatar::of('https://pictures.example.com/a.png?size=40&x="1"', new ByScreen(Shape::Circle), 'Ada Lovelace', new ByScreen(null))?->toHtml())
        ->toBe('<span class="trama-avatar trama-shape-circle" aria-hidden="true"><span class="trama-avatar-initials">AL</span><img class="trama-loading" src="https://pictures.example.com/a.png?size=40&amp;x=&quot;1&quot;" alt="" loading="lazy" x-data x-init="$el.complete && $el.naturalWidth === 0 && $el.remove()" x-on:error="$el.remove()"></span>');
});

it('draws an avatar in a row with its name, the name with its label, in each shape, Circle by default', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([
        $display->row([$display->avatar('https://pictures.example.com/ada.png', 'Ada Lovelace')->size(Size::Large), $display->text('Ada Lovelace')->label('Person')]),
        $display->row([$display->avatar(null, 'Acme')->shape(Shape::Rounded), $display->text('Acme')]),
        $display->row([$display->avatar('https://pictures.example.com/team.png', 'Loom makers')->shape(Shape::Square), $display->text('Loom makers')]),
        $display->row([$display->avatar(null, 'Acme')->shape(Shape::None), $display->text('Acme')]),
    ])->render();

    expect(avatarsDrawn($html))->toBe([
        ['circle', 'AL', 'https://pictures.example.com/ada.png'],
        ['rounded', 'A', null],
        ['square', 'LM', 'https://pictures.example.com/team.png'],
    ])
        ->and(withoutMarks($html))->toMatch('#<div class="trama-container trama-row">\s*<div class="trama-display-piece"><span class="trama-display-size-large"><span class="trama-avatar trama-shape-circle" aria-hidden="true">.*?</span></span></div>\s*<dl class="trama-display-value">\s*<dt class="trama-display-label">Person</dt>\s*<dd class="trama-display-text">Ada Lovelace</dd>#s');
});

it('draws no avatar in the skeleton of a display, and a grey bar for the text under its label', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->skeleton([$display->row([$display->avatar('https://pictures.example.com/ada.png', 'Ada'), $display->text(null)->label('Person')])], 'Loading')->render();

    expect($html)->toContain('trama-skeleton-bar');
});

it('draws the avatar of each row of a raw column, with the shape each row says', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf(
        [$column->raw('owner', fn (CellFactory $cell, array $row): array => [$cell->row([$cell->avatar($row['picture'], $row['owner'])->shape($row['organisation'] ? Shape::Rounded : Shape::Circle), $cell->text($row['owner'])])])],
        [
            ['id' => '1', 'owner' => 'acme', 'picture' => 'https://pictures.example.com/acme.png', 'organisation' => true],
            ['id' => '2', 'owner' => 'acme-ana', 'picture' => null, 'organisation' => false],
        ],
    );

    expect(avatarsDrawn($html))->toBe([
        ['rounded', 'A', 'https://pictures.example.com/acme.png'],
        ['circle', 'AA', null],
    ]);
});
