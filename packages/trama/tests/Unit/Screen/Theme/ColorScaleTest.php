<?php

declare(strict_types=1);

use Trama\Screen\Theme\ColorScale;
use Trama\Screen\Theme\TramaTheme;

function scaleWith(string $shade500): ColorScale
{
    return new ColorScale(
        shade50: '#FAFAF9',
        shade100: '#F2F2F0',
        shade200: '#D9D9D4',
        shade300: '#C4C4BF',
        shade400: '#A3A3A3',
        shade500: $shade500,
        shade600: '#5C5C5C',
        shade700: '#3D3D3D',
        shade800: '#2E2E2E',
        shade900: '#171717',
        shade950: '#0A0A0A',
    );
}

it('lists its eleven shades from the lightest to the darkest', function (): void {
    $shades = scaleWith('#737373')->shades();

    expect(array_keys($shades))->toBe([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950])
        ->and($shades[500])->toBe('#737373');
});

it('refuses a shade that is not a six digit colour, naming the shade', function (string $color): void {
    expect(fn () => scaleWith($color))
        ->toThrow(InvalidArgumentException::class, 'Shade 500');
})->with(['', 'red', '#FFF', 'rgb(0, 0, 0)', '#12345G']);

it('ships a default theme with whole scales', function (): void {
    $theme = new TramaTheme;

    expect($theme->primaryColor()->shade400)->toBe('#C8F03C')
        ->and($theme->grayColor()->shade950)->toBe('#0A0A0A');
});
