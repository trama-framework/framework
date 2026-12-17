<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Psr\Log\LoggerInterface;
use Trama\Record\Recording;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Page\PieceRenderer;
use Trama\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Browser', 'Bench');

/** The record of a request, for a test that builds by hand what a request would build. */
function aRecording(): Recording
{
    return new Recording('4bf92f3577b34da6a3ce929d0e0e4736', 'GET', '/somewhere', null, null, null, app(LoggerInterface::class));
}

/**
 * Pieces of a page and the organisers that place them, a grid, a section, a
 * row and a stack, drawn as a page draws them, with no request around them.
 *
 * @param  list<mixed>  $blocks  built with the block factory; no table and no display
 */
function drawnOnAPage(array $blocks): string
{
    $place = static function (array $items) use (&$place): array {
        return array_map(static fn (mixed $item): mixed => app(PageLayout::class)->organiser($item, $place) ?? app(PieceRenderer::class)->render($item), $items);
    };

    /** @var view-string $view */
    $view = 'trama::page.blocks';

    return view($view, ['blocks' => $place($blocks)])->render();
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
/**
 * The blocks of a page that wait for a reference of record: mounted with the
 * page as their skeletons, each with the event that loads every block of its
 * reference.
 *
 * @return list<array{snapshot: string, event: string}>
 */
function waitingBlocksOf(string $html): array
{
    preg_match_all('/<[a-z]+ [^>]*wire:snapshot="[^"]+"[^>]*>/', $html, $roots);

    $waiting = [];

    foreach ($roots[0] as $root) {
        $decoded = html_entity_decode($root, ENT_QUOTES);

        if (preg_match('/wire:snapshot="([^"]+)"/', $root, $snapshot) && preg_match('/Livewire\.dispatch\(\'(trama-reference\.[a-z0-9.]+)\'\)/', $decoded, $event)) {
            $waiting[] = ['snapshot' => html_entity_decode($snapshot[1], ENT_QUOTES), 'event' => $event[1]];
        }
    }

    return $waiting;
}

/**
 * The blocks of one reference loaded as the browser loads them when the
 * first is seen: each asked by the event of the reference, in one request.
 *
 * @param  list<array{snapshot: string, event: string}>  $blocks
 */
function loadTogether(array $blocks): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => array_map(static fn (array $block): array => ['snapshot' => $block['snapshot'], 'updates' => (object) [], 'calls' => [['method' => '__dispatch', 'params' => [$block['event'], []]]]], $blocks),
    ], ['X-Livewire' => '1']);
}

function seen(string $address): string
{
    $html = (string) test()->get($address)->assertOk()->getContent();

    // The blocks of each reference, loaded together.
    $byReference = [];

    foreach (waitingBlocksOf($html) as $block) {
        $byReference[$block['event']][] = $block;
    }

    foreach ($byReference as $blocks) {
        foreach (loadTogether($blocks)->assertOk()->json('components') as $loaded) {
            $html .= (string) ($loaded['effects']['html'] ?? '');
        }
    }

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
