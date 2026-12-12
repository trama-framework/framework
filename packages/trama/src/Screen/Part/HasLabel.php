<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Closure;

/**
 * The label of a component: of a piece, of a column (its header), of a
 * field. The component keeps it in its property $label, null for none.
 */
trait HasLabel
{
    /**
     * A text that names it, and, when written, a function that receives its
     * style and answers it changed:
     * fn (LabelStyle $label) => $label->below()->icon(...).
     *
     * @param  ?Closure(LabelStyle): LabelStyle  $style
     */
    public function label(string $label, ?Closure $style = null): static
    {
        return clone ($this, ['label' => Label::of($label, $style)]);
    }

    /**
     * Its label with its style, or null for none.
     *
     * @internal
     */
    public function labelPart(): ?Label
    {
        return $this->label;
    }
}
