<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Throwable;
use Trama\Record\BlockCall;
use Trama\Record\ProjectMethodCall;
use Trama\Record\TramaMethodCall;

/**
 * Says what was asked of a block, for the record of its update: the method
 * that was called and, only for a method Trama itself defines, its arguments.
 *
 * Which methods those are is a written list, by the exact class of the block.
 * The arguments of any other method are never read: they may be what a
 * person typed.
 *
 * @internal
 */
final readonly class WhatWasAsked
{
    /** The longest text kept of one argument. */
    private const int LONGEST = 200;

    /** @var array<class-string<BlockComponent>, list<string>> */
    private const array METHODS_OF_TRAMA = [
        TableBlockComponent::class => ['goToPage', 'goToCursor', 'sortBy', 'showFromAddress'],
    ];

    /**
     * @param  array<array-key, mixed>  $arguments  what the browser sent, unchecked
     */
    public function of(BlockComponent $block, string $method, array $arguments): BlockCall
    {
        if (! in_array($method, self::METHODS_OF_TRAMA[$block::class] ?? [], true)) {
            return new ProjectMethodCall($method);
        }

        return new TramaMethodCall($method, array_map($this->text(...), array_values($arguments)));
    }

    /** An argument as JSON writes it, cut: it is whatever the browser sent, of any size. */
    private function text(mixed $argument): string
    {
        try {
            $text = json_encode($argument, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (Throwable) {
            return get_debug_type($argument);
        }

        return mb_strlen($text) > self::LONGEST ? mb_substr($text, 0, self::LONGEST) : $text;
    }
}
