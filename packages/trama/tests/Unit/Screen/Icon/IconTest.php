<?php

declare(strict_types=1);

use Trama\Screen\Icon\Icon;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Tests\Fixtures\Icons\AcmeIcon;

it('is the file bin/icons.php writes, never edited by hand', function (): void {
    exec('php '.escapeshellarg(__DIR__.'/../../../../bin/icons.php').' --print 2>&1', $output, $status);

    expect($status)->toBe(0)
        ->and(implode("\n", $output)."\n")->toBe(file_get_contents(__DIR__.'/../../../../src/Screen/Icon/Icon.php'));
});

it('has a file for every case, in every size', function (): void {
    $missing = [];

    foreach (Icon::cases() as $icon) {
        foreach (IconSize::cases() as $size) {
            if (! is_file($icon->svgPath($size))) {
                $missing[] = "{$icon->name} at {$size->value}";
            }
        }
    }

    expect(Icon::cases())->not->toBeEmpty()
        ->and($missing)->toBe([]);
});

it('gives, for each size, the drawing Heroicons made for that size', function (IconSize $size, string $file, string $viewBox, string $class): void {
    expect(Icon::Users->svgPath($size))->toEndWith("/resources/svg/{$file}")
        ->and((new IconRenderer)->render(Icon::Users, $size)->toHtml())
        ->toStartWith('<svg class="fi-icon '.$class.'" aria-hidden="true"')
        ->toContain('viewBox="'.$viewBox.'"');
})->with([
    'large, the outline' => [IconSize::Large, 'o-users.svg', '0 0 24 24', 'fi-size-lg'],
    'medium, the mini' => [IconSize::Medium, 'm-users.svg', '0 0 20 20', 'fi-size-md'],
    'small, the micro' => [IconSize::Small, 'c-users.svg', '0 0 16 16', 'fi-size-sm'],
]);

it('draws an icon of a project that has one drawing, whatever the size', function (IconSize $size, string $class): void {
    expect((new IconRenderer)->render(AcmeIcon::Loom, $size)->toHtml())
        ->toStartWith('<svg class="fi-icon '.$class.'" aria-hidden="true"')
        ->toContain('data-acme="loom"', 'viewBox="0 0 24 24"');
})->with([[IconSize::Large, 'fi-size-lg'], [IconSize::Medium, 'fi-size-md'], [IconSize::Small, 'fi-size-sm']]);

it('names a case after its icon', function (): void {
    expect(Icon::Users->value)->toBe('users')
        ->and(Icon::Squares2x2->value)->toBe('squares-2x2')
        ->and(Icon::ArrowTopRightOnSquare->value)->toBe('arrow-top-right-on-square');
});

it('draws the file of an icon with the classes of an icon, and the ones of where it is drawn', function (): void {
    $html = (new IconRenderer)->render(AcmeIcon::Loom, IconSize::Large, 'fi-sidebar-item-icon')->toHtml();

    expect($html)
        ->toStartWith('<svg class="fi-icon fi-size-lg fi-sidebar-item-icon" aria-hidden="true" xmlns=')
        ->toContain('data-acme="loom"')
        ->toEndWith('</svg>');
});

it('says which icon has no file, and where the file was looked for', function (): void {
    expect(fn () => (new IconRenderer)->render(AcmeIcon::Lost, IconSize::Large))
        ->toThrow(LogicException::class, 'The icon ['.AcmeIcon::class.'::Lost] has no SVG file at ['.AcmeIcon::Lost->svgPath(IconSize::Large).']');
});
