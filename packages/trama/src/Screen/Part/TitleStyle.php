<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

/**
 * How the title of a component is drawn: with an icon before it, and a
 * description under it.
 */
final readonly class TitleStyle
{
    use HasIcon;

    /** @internal A project receives a style in the function of title(). */
    public function __construct(
        public ?IconPart $icon = null,
        public ?string $description = null,
    ) {}

    /** A short text under the title, that says what the component holds. */
    public function description(string $description): self
    {
        return clone ($this, ['description' => $description]);
    }
}
