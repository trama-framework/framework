<?php

declare(strict_types=1);

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Size;
use Trama\Screen\Table\ColumnFactory;

/*
 * A picture in the place of the text of a value of a display and of a cell:
 * a logo, a photo, a preview, at a height of the scale of the panel, with the
 * text as its alternative.
 */

it('draws a picture in the place of the text of a value, at the height of its size, with the text as its alternative', function (?Size $size, string $class): void {
    $value = (new DisplayFactory)->value('Logo', 'Acme "Loom"');

    $html = app(DisplayRenderer::class)->render([$size === null ? $value->image('https://pictures.example.com/acme.png') : $value->image('https://pictures.example.com/acme.png', $size)])->render();

    expect($html)->toContain('<img class="trama-picture trama-picture-'.$class.'" src="https://pictures.example.com/acme.png" alt="Acme &quot;Loom&quot;" loading="lazy">')
        ->not->toContain('>Acme &quot;Loom&quot;</dd>');
})->with([
    'the default' => [null, 'medium'],
    'small' => [Size::Small, 'small'],
    'extra large' => [Size::ExtraLarge, 'extra-large'],
]);

it('draws the text of a value with no address, the short dash of a missing one, and a grey bar in a skeleton', function (): void {
    $display = new DisplayFactory;
    $values = [
        $display->value('Logo', 'Acme')->image(null),
        $display->value('Photo', null)->image('https://pictures.example.com/a.png'),
    ];

    expect(app(DisplayRenderer::class)->render($values)->render())->not->toContain('trama-picture')->toContain('>Acme</dd>')
        ->and(app(DisplayRenderer::class)->skeleton($values, 'Loading')->render())->not->toContain('trama-picture')->toContain('trama-skeleton-bar');
});

it('draws in a column the picture of each row from a property of the row, and the text of a row with none', function (): void {
    $html = aTableOf(
        [(new ColumnFactory)->text('brand')->image('logo', Size::Small)],
        [['id' => '1', 'brand' => 'Acme', 'logo' => 'https://pictures.example.com/acme.png'], ['id' => '2', 'brand' => 'Other', 'logo' => null]],
    );

    expect($html)->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm"><img class="trama-picture trama-picture-small" src="https://pictures.example.com/acme.png" alt="Acme" loading="lazy"></div>')
        ->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm">Other</div>');
});

it('refuses a picture with an icon, a swatch or an avatar, naming the value or the column', function (Closure $draw, string $message): void {
    expect($draw)->toThrow(LogicException::class, $message);
})->with([
    'a value with an icon' => [
        fn () => app(DisplayRenderer::class)->render([(new DisplayFactory)->value('Logo', 'Acme')->image('https://pictures.example.com/a.png')->icon(Icon::Photo)])->render(),
        'The value [Logo] of a display has an image and an icon. An image takes the place of the text: write one of them.',
    ],
    'a column with an avatar' => [
        fn () => aTableOf([(new ColumnFactory)->text('brand')->image('logo')->avatar('logo')], [['id' => '1', 'brand' => 'Acme', 'logo' => 'https://pictures.example.com/a.png']]),
        'The column [brand] has an image and an avatar. An image takes the place of the text: write one of them.',
    ],
]);
