<?php

declare(strict_types=1);

it('serves the built files with their type and a long cache', function (string $file, string $type): void {
    $response = $this->get("/trama/assets/{$file}")->assertOk();

    expect($response->headers->get('Content-Type'))->toBe($type)
        ->and($response->headers->get('Cache-Control'))->toContain('immutable');
})->with([
    ['panel.css', 'text/css; charset=utf-8'],
    ['panel.js', 'text/javascript; charset=utf-8'],
    ['support.js', 'text/javascript; charset=utf-8'],
    ['fonts/inter.woff2', 'font/woff2'],
]);

it('serves nothing outside the built files', function (string $file): void {
    $this->get("/trama/assets/{$file}")->assertNotFound();
})->with([
    'missing.css',
    '../composer.json',
    '../src/TramaServiceProvider.php',
    'fonts/../../composer.json',
    'fonts',
]);
