<?php

declare(strict_types=1);

namespace Trama\Screen\NextStep;

use LogicException;
use UnitEnum;

/**
 * What the screen does after an interaction: a click on a row, the submit of
 * a form. This class is abstract: each step is one class below it, built
 * with the factory of next steps, and it holds what every step may say
 * besides: a notification to show, and what reloads. A method that may
 * answer any step is typed with it.
 */
abstract readonly class NextStep
{
    /**
     * @internal A project builds a step with the factory of next steps.
     *
     * @param  ?string  $notification  the text of the notification the step shows, or null for none
     * @param  list<UnitEnum>  $blocksReloaded  the names of the blocks that reload, when the screen stays
     * @param  bool  $pageReloaded  whether every block of the page reloads, when the screen stays
     */
    protected function __construct(
        public ?string $notification = null,
        public array $blocksReloaded = [],
        public bool $pageReloaded = false,
    ) {}

    /**
     * Shows a notification with this text once the step is taken: on the
     * page that stays, or on the page the step leads to.
     */
    public function notify(string $text): static
    {
        return clone ($this, ['notification' => $text]);
    }

    /**
     * After a submit that stays on the page, the blocks named reload: each
     * asks its source again. A block is named with ->name(), with a case of
     * an enum of the project, and here by the same case. Without it, and
     * without reloadPage(), only the block the submit came from reloads. A
     * case no block of the page has is refused.
     *
     * @param  list<UnitEnum>  $names
     */
    public function reloadBlocks(array $names): static
    {
        array_map(self::refuseWhatIsNotAName(...), $names);

        return clone ($this, ['blocksReloaded' => $names]);
    }

    /** A name of a block is a case of an enum, whatever the analysis of a project let through. */
    private static function refuseWhatIsNotAName(mixed $name): void
    {
        if (! $name instanceof UnitEnum) {
            throw new LogicException('reloadBlocks() takes the names of the blocks that reload, each a case of an enum of the project, and was given a '.get_debug_type($name).'. A block is named with ->name(CustomerBlock::Details), and reloaded by that same case: never by a text.');
        }
    }

    /**
     * After a submit that stays on the page, every block of the page
     * reloads: each asks its source again.
     */
    public function reloadPage(): static
    {
        return clone ($this, ['pageReloaded' => true]);
    }
}
