<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Screen\Service\StyleClasses;

/**
 * The label of a component: a text that names it, with its style.
 *
 * @internal Written with label() on the component.
 */
final readonly class Label
{
    public function __construct(
        public string $text,
        public LabelStyle $style = new LabelStyle,
    ) {}

    /**
     * A label, its style given by the function, which receives the style and
     * answers it changed.
     *
     * @param  ?Closure(LabelStyle): LabelStyle  $style
     */
    public static function of(string $text, ?Closure $style): self
    {
        return new self($text, Styled::by($style, new LabelStyle, 'label()'));
    }

    /** Its icon and its text, escaped. */
    public function html(): Htmlable
    {
        return new HtmlString($this->style->iconHtml().e($this->text));
    }

    /**
     * Its icon and its text, in a place that is not its own, such as the head
     * of a column or the label of a field: hidden, read by a screen reader
     * alone; its other classes go on that place. It has nothing to stand
     * below there: below() is refused, naming the place.
     */
    public function inline(string $place): Htmlable
    {
        if ($this->style->isBelow()) {
            throw new LogicException("The label [{$this->text}] of {$place} is written below(). A label stands below a piece it names; {$place} has its own place for it: remove below().");
        }

        $html = $this->html()->toHtml();

        $hidden = StyleClasses::hidden($this->style->hidden);

        return new HtmlString($hidden === '' ? $html : '<span class="'.$hidden.'">'.$html.'</span>');
    }
}
