<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

/**
 * One component of the gallery: what it is, and the states it is shown in.
 *
 * The gallery is for whoever builds Trama or a panel. A story does not
 * replace the documentation: it shows the component working.
 *
 * @internal
 */
abstract class Story
{
    abstract public function title(): string;

    /**
     * What the component is and when it is used, in a sentence or two.
     */
    abstract public function description(): string;

    /**
     * @return list<StoryCase>
     */
    abstract public function cases(): array;

    /**
     * The values the fields of the story start with, by the name of the field.
     *
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return [];
    }

    /**
     * Errors that are always shown, by the name of the field, so the story
     * has a field in its invalid state.
     *
     * @return array<string, string>
     */
    public function errors(): array
    {
        return [];
    }
}
