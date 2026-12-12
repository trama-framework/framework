<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Closure;
use Trama\Screen\Part\AffixStyle;
use Trama\Screen\Part\HasLabel;
use Trama\Screen\Part\HintStyle;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Styled;

/**
 * One field of a form.
 *
 * @template-covariant TViewData of object
 */
abstract class Field
{
    use HasLabel;

    private ?Label $label = null;

    private bool $required = false;

    private bool $disabled = false;

    private ?string $replacedView = null;

    private ?string $hint = null;

    private HintStyle $hintStyle;

    /** @var array<string, AffixStyle> what stands inside the box, by the name of its position */
    private array $affixes = [];

    final public function __construct(public readonly string $name)
    {
        $this->hintStyle = new HintStyle;
    }

    /**
     * The Blade view that draws the field. It receives one variable, $data.
     * A class of a project overrides this to use its own view everywhere.
     */
    abstract public function view(): string;

    /**
     * Uses another view for this field, at this place of use only.
     * The view receives the same $data.
     */
    public function useView(string $view): static
    {
        return clone ($this, ['replacedView' => $view]);
    }

    /**
     * What the view receives: the common part of every field, and what this field adds.
     *
     * @return TViewData
     */
    abstract public function viewData(FieldViewData $field): object;

    /**
     * A short text that explains the field: an (i) next to its label, with
     * the text in a tooltip. What Trama has to say of the field goes in the
     * same tooltip, under it. When written, a function receives the style of
     * the hint and answers it changed: an option of the field is chained, an
     * option of a part is reached through the function of that part.
     *
     * @param  ?Closure(HintStyle): HintStyle  $style
     */
    public function hint(string $text, ?Closure $style = null): static
    {
        return clone ($this, ['hint' => $text, 'hintStyle' => Styled::by($style, new HintStyle, 'hint()')]);
    }

    /**
     * What stands inside the box, before the value or after it: a short
     * text, an icon, or both, as the function says, which receives the style
     * of the affix and answers it changed:
     * fn (AffixStyle $affix) => $affix->text('R$') or ->icon(Icon::Envelope).
     * Two affixes are two calls. It is only seen: nothing happens on a click.
     * A field with no box of a text, or none they fit in, refuses it.
     *
     * @param  Closure(AffixStyle): AffixStyle  $style
     */
    public function affix(AffixPosition $position, Closure $style): static
    {
        return clone ($this, ['affixes' => [...$this->affixes, $position->name => Styled::by($style, new AffixStyle, 'affix()')]]);
    }

    /**
     * The hint of the project, or null.
     *
     * @internal
     */
    final public function resolvedHint(): ?string
    {
        return $this->hint;
    }

    /**
     * The classes of the text of the hint, on each screen.
     *
     * @internal
     */
    final public function hintClasses(): string
    {
        return $this->hintStyle->textClasses();
    }

    /**
     * What stands inside the box at that position, or null for nothing.
     *
     * @internal
     */
    final public function affixAt(AffixPosition $position): ?AffixStyle
    {
        return $this->affixes[$position->name] ?? null;
    }

    /**
     * Whether the field draws a prefix and a suffix inside its box. A field
     * that has no box of a text, or none they fit in, does not.
     *
     * @internal
     */
    public function drawsAffixes(): bool
    {
        return false;
    }

    /**
     * Presentation validation. The API still validates.
     */
    public function required(): static
    {
        return clone ($this, ['required' => true]);
    }

    /** Shows the field with its value and does not let the person change it. */
    public function disabled(): static
    {
        return clone ($this, ['disabled' => true]);
    }

    /**
     * The label given to the field, or one made from its name:
     * "billingAddress.zipCode" becomes "Zip code".
     */
    final public function resolvedLabel(): string
    {
        return $this->resolvedLabelPart()->text;
    }

    /**
     * The label with its style: the one given with label(), or one made from
     * its name.
     *
     * @internal
     */
    final public function resolvedLabelPart(): Label
    {
        if ($this->label !== null) {
            return $this->label;
        }

        $property = substr((string) strrchr('.'.$this->name, '.'), 1);
        $words = strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])|[_-]+/', ' ', $property));

        return new Label(ucfirst(trim($words)));
    }

    /**
     * The view given at the place of use, or the one of the class.
     */
    final public function resolvedView(): string
    {
        return $this->replacedView ?? $this->view();
    }

    /** Whether the field was marked as required. */
    final public function isRequired(): bool
    {
        return $this->required;
    }

    /** Whether the field was marked as disabled. */
    final public function isDisabled(): bool
    {
        return $this->disabled;
    }
}
