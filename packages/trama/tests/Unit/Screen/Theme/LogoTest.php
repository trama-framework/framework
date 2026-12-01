<?php

declare(strict_types=1);

use Trama\Screen\Theme\Logo;

it('needs only the light version, with a visible default height', function (): void {
    $logo = new Logo(light: 'resources/brand/acme.svg');

    expect($logo->dark)->toBeNull()->and($logo->height)->toBe('1.5rem');
});

it('refuses a height that is not a size', function (string $height): void {
    expect(fn () => new Logo(light: 'logo.svg', height: $height))
        ->toThrow(InvalidArgumentException::class, 'The height of a logo');
})->with(['', '24', 'tall', '1.5rem; color: red', '100%']);
