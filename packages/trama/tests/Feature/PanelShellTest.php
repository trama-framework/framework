<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\BrandedPanel;
use Trama\Tests\Fixtures\PlainPanel;

beforeEach(function (): void {
    Route::middleware('web')->group(PlainPanel::routes());
    Route::middleware('web')->group(BrandedPanel::routes());
});

it('shows the shell of a panel at its address', function (): void {
    $this->get('/admin')
        ->assertOk()
        ->assertSee('<title>Trama</title>', escape: false)
        ->assertSee('fi-panel-admin')
        ->assertSee('This panel has no pages yet');
});

it('prints the default theme as the variables the inherited styles read', function (): void {
    $html = $this->get('/admin')->assertOk()->getContent();

    expect($html)
        ->toContain('--primary-400:oklch(')
        ->toContain('--gray-950:oklch(')
        ->toContain('--danger-500:oklch(')
        ->toContain("--font-family:'Inter'")
        ->toContain("--font-family-heading:'JetBrains Mono'")
        ->toContain("--font-family-mono:'JetBrains Mono'")
        ->toContain('--default-theme-mode: system')
        ->toContain('fi-theme-switcher')
        ->not->toContain('--radius-lg:')
        ->not->toContain('--tw-shadow:0 0 #0000');
});

it('applies what a theme of the project overrides', function (): void {
    $html = $this->get('/back-office/acme')->assertOk()->getContent();

    expect($html)
        ->toContain('<title>Acme</title>')
        ->toContain('fi-panel-back-office-acme')
        ->toContain("--font-family:'Proxima Nova'")
        ->toContain("--font-family-heading:'JetBrains Mono'")
        ->toContain('--radius-lg:0rem')
        ->toContain('--tw-shadow:0 0 #0000 !important')
        ->toContain('--default-theme-mode: dark')
        ->toContain('class="fi dark"')
        ->not->toContain('fi-theme-switcher');
});

it('gives the two panels different primary colours', function (): void {
    $variable = fn (string $html): string => (string) str($html)->match('/--primary-500:[^;]+/');

    $plain = $variable((string) $this->get('/admin')->getContent());
    $this->refreshApplication();
    Route::middleware('web')->group(BrandedPanel::routes());
    $branded = $variable((string) $this->get('/back-office/acme')->getContent());

    expect($plain)->not->toBe('')->and($branded)->not->toBe('')->and($branded)->not->toBe($plain);
});

it('serves a font file of the theme from the application', function (): void {
    $directory = base_path('fonts');
    @mkdir($directory);
    file_put_contents($directory.'/proxima-regular.woff2', 'font');

    $html = (string) $this->get('/back-office/acme')->getContent();

    expect($html)->toContain("font-family:'Proxima Nova'")
        ->toContain('/back-office/acme/_trama/fonts/0');

    $this->get('/back-office/acme/_trama/fonts/0')->assertOk();

    unlink($directory.'/proxima-regular.woff2');

    $this->get('/back-office/acme/_trama/fonts/0')->assertNotFound();
});

it('refuses two panels at the same address, naming both', function (): void {
    expect(fn () => Route::group([], PlainPanel::routes()))
        ->toThrow(LogicException::class, 'have the same address [/admin]');
});

it('lets the application wrap a panel in what the router offers', function (): void {
    Route::getRoutes()->refreshNameLookups();

    expect(Route::getRoutes()->getByName('trama.admin.home')?->gatherMiddleware())->toBe(['web']);
});

it('shows the name of the panel when its theme has no logo', function (): void {
    $html = (string) $this->get('/admin')->assertOk()->getContent();

    expect($html)->toContain('<div class="fi-logo">Trama</div>')->not->toContain('<img');
});

it('shows the logo of the theme, in its light and its dark version', function (): void {
    @mkdir(base_path('brand'));
    file_put_contents(base_path('brand/acme.svg'), '<svg xmlns="http://www.w3.org/2000/svg"/>');

    $html = (string) $this->get('/back-office/acme')->assertOk()->getContent();

    expect($html)
        ->toContain('/back-office/acme/_trama/logo/light')
        ->toContain('/back-office/acme/_trama/logo/dark')
        ->toContain('class="fi-logo fi-logo-light"')
        ->toContain('class="fi-logo fi-logo-dark"')
        ->toContain('alt="Acme"')
        ->toContain('style="height: 2rem"');

    $this->get('/back-office/acme/_trama/logo/light')->assertOk();
    $this->get('/back-office/acme/_trama/logo/dark')->assertNotFound();
    $this->get('/back-office/acme/_trama/logo/other')->assertNotFound();
    $this->get('/admin/_trama/logo/light')->assertNotFound();

    unlink(base_path('brand/acme.svg'));
});

it('gives a file of the theme an address that changes with the file', function (): void {
    @mkdir(base_path('brand'));
    $address = fn (): string => (string) str((string) $this->get('/back-office/acme')->getContent())
        ->match('#/back-office/acme/_trama/logo/light\\?v=[0-9a-z]+#');

    file_put_contents(base_path('brand/acme.svg'), '<svg xmlns="http://www.w3.org/2000/svg"/>');
    $first = $address();

    file_put_contents(base_path('brand/acme.svg'), '<svg xmlns="http://www.w3.org/2000/svg" width="1"/>');
    $second = $address();

    expect($first)->not->toBe('')->and($second)->not->toBe('')->and($second)->not->toBe($first);

    $response = $this->get($second)->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('immutable');

    unlink(base_path('brand/acme.svg'));
});
