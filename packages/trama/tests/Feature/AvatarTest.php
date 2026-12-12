<?php

declare(strict_types=1);

use Trama\Data\SortDirection;
use Trama\Screen\Avatar;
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

it('draws an avatar in a row with its name, under the label of the row, in each shape, Circle by default', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([
        $display->row([$display->avatar('https://pictures.example.com/ada.png', 'Ada Lovelace')->size(Size::Large), $display->text('Ada Lovelace')])->label('Person'),
        $display->row([$display->avatar(null, 'Acme', Shape::Rounded), $display->text('Acme')])->label('Organisation'),
        $display->row([$display->avatar('https://pictures.example.com/team.png', 'Loom makers', Shape::Square), $display->text('Loom makers')])->label('Team'),
        $display->row([$display->avatar(null, 'Acme', Shape::None), $display->text('Acme')])->label('Logo'),
    ])->render();

    expect(avatarsDrawn($html))->toBe([
        ['circle', 'AL', 'https://pictures.example.com/ada.png'],
        ['rounded', 'A', null],
        ['square', 'LM', 'https://pictures.example.com/team.png'],
    ])
        ->and($html)->toMatch('#<dt class="trama-display-label">Person</dt>\s*<dd class="trama-display-text"><div class="trama-container trama-row"><span class="trama-display-size-large"><span class="trama-avatar trama-avatar-circle" aria-hidden="true">.*?</span></span>Ada Lovelace</div></dd>#')
        ->toMatch('#<dt class="trama-display-label">Logo</dt>\s*<dd class="trama-display-text"><div class="trama-container trama-row">Acme</div></dd>#');
});

it('draws no avatar in the skeleton of a display: the grey bar stands for the row under its label', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->skeleton([$display->row([$display->avatar('https://pictures.example.com/ada.png', 'Ada'), $display->text(null)])->label('Person')], 'Loading')->render();

    expect($html)->not->toContain('trama-avatar')->toContain('trama-skeleton-bar');
});

it('draws the avatar of each row of a raw column, with the shape each row says', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf(
        [$column->raw('owner', fn (CellFactory $cell, array $row): array => [$cell->row([$cell->avatar($row['picture'], $row['owner'], $row['organisation'] ? Shape::Rounded : Shape::Circle), $cell->text($row['owner'])])])],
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
