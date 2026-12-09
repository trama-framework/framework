<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Psr\Log\LoggerInterface;
use Trama\Record\Recording;
use Trama\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Browser', 'Bench');

/** The record of a request, for a test that builds by hand what a request would build. */
function aRecording(): Recording
{
    return new Recording('4bf92f3577b34da6a3ce929d0e0e4736', 'GET', '/somewhere', null, null, null, app(LoggerInterface::class));
}

/**
 * Each block of a page that loads when it is seen: its state, as the browser holds it, and what its skeleton asks to be
 * loaded with, signed.
 *
 * @return list<array{snapshot: string, load: string}>
 */
function lazyBlocksOf(string $html): array
{
    preg_match_all('/<[a-z]+ [^>]*wire:snapshot="[^"]+"[^>]*>/', $html, $roots);

    $lazy = [];

    foreach ($roots[0] as $root) {
        if (preg_match('/wire:snapshot="([^"]+)"/', $root, $snapshot) && preg_match('/__lazyLoad\((?:\'|&#039;)([^\'&]+)(?:\'|&#039;)\)/', $root, $load)) {
            $lazy[] = ['snapshot' => html_entity_decode($snapshot[1], ENT_QUOTES), 'load' => $load[1]];
        }
    }

    return $lazy;
}

/**
 * Loads a block that loads when it is seen, as the browser does when it enters the visible area.
 *
 * @param  array{snapshot: string, load: string}  $block
 */
function load(array $block): TestResponse
{
    return onTheTable($block['snapshot'], '__lazyLoad', $block['load']);
}

/**
 * A page as a person sees it once every block of it was loaded: the page,
 * then each block that loads when it is seen, loaded as the browser does.
 */
function seen(string $address): string
{
    $html = (string) test()->get($address)->assertOk()->getContent();

    foreach (lazyBlocksOf($html) as $block) {
        $loaded = load($block);
        $html .= (string) $loaded->json('components.0.effects.html');

        // What the plugins of the panel show for that load, which the script of Trama puts at the foot of the page.
        foreach ($loaded->json('components.0.effects.dispatches') ?? [] as $sent) {
            $html .= is_string($sent['params']['html'] ?? null) ? $sent['params']['html'] : '';
        }
    }

    return $html;
}

/**
 * The state of each block of a page once it loaded, as the browser then
 * holds it: a block that comes with its page as the page gave it, the others
 * as their load answered.
 *
 * @return list<string>
 */
function loadedBlocksOf(string $address): array
{
    $html = (string) test()->get($address)->assertOk()->getContent();
    $lazy = array_column(lazyBlocksOf($html), null, 'snapshot');

    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found);

    return array_map(static function (string $snapshot) use ($lazy): string {
        $snapshot = html_entity_decode($snapshot, ENT_QUOTES);

        return isset($lazy[$snapshot]) ? (string) load($lazy[$snapshot])->json('components.0.snapshot') : $snapshot;
    }, $found[1]);
}
