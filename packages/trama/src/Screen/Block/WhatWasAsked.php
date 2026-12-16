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

    /**
     * What Livewire asks of every block, by the name the record gives it: a
     * block that loads apart being loaded, and a block asked again, which is
     * what "Try again" does when its API failed.
     *
     * @var array<string, string>
     */
    private const array OF_EVERY_BLOCK = [
        '__lazyLoad' => 'load',
        // The event of a shared reference: its blocks loading together, or asked again together.
        '__dispatch' => 'load',
        '$refresh' => '$refresh',
    ];

    /** @var array<class-string<BlockComponent>, list<string>> */
    private const array METHODS_OF_TRAMA = [
        TableBlockComponent::class => ['goToPage', 'goToCursor', 'sortBy', 'changeSize', 'showFromAddress', 'applyFilters', 'clearFilters'],
        // Of a submit, its place among the actions of the form: the values of the form are never an argument.
        FormBlockComponent::class => ['submit'],
    ];

    /**
     * The methods of Trama whose arguments are what a person typed: their
     * name is kept, and in the place of each argument, that it is not shown.
     *
     * @var array<class-string<BlockComponent>, list<string>>
     */
    private const array TYPED_BY_THE_PERSON = [
        TableBlockComponent::class => ['applyFilters'],
    ];

    /** What is kept in the place of an argument a person typed. */
    private const string NOT_SHOWN = '[not shown]';

    /**
     * @param  array<array-key, mixed>  $arguments  what the browser sent, unchecked
     */
    public function of(BlockComponent $block, string $method, array $arguments): BlockCall
    {
        // Their arguments are Livewire's own: what a block that loads apart was mounted with, signed. Nothing of it is shown.
        if (isset(self::OF_EVERY_BLOCK[$method])) {
            return new TramaMethodCall(self::OF_EVERY_BLOCK[$method], []);
        }

        if (! in_array($method, self::METHODS_OF_TRAMA[$block::class] ?? [], true)) {
            return new ProjectMethodCall($method);
        }

        // The values of the filters: a filter may carry what the contract of its API hides in a query.
        if (in_array($method, self::TYPED_BY_THE_PERSON[$block::class] ?? [], true)) {
            return new TramaMethodCall($method, array_fill(0, count($arguments), self::NOT_SHOWN));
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
