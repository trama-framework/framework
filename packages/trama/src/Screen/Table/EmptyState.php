<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\Icon\IconSet;

/**
 * What a table shows when it has no records: a title, and optionally a line
 * of description and an icon.
 */
final class EmptyState
{
    /** @internal */
    public private(set) ?string $description = null;

    /** @internal */
    public private(set) ?IconSet $icon = null;

    /**
     * @internal A table builds its empty state with the empty state factory.
     */
    public function __construct(public readonly string $title) {}

    /**
     * One supporting line, under the title.
     */
    public function description(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * The icon drawn above the title: a case of Icon, or of an enum of the
     * project that implements IconSet. Without it, no icon is drawn.
     */
    public function icon(IconSet $icon): static
    {
        $this->icon = $icon;

        return $this;
    }
}
