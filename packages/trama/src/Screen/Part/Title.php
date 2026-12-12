<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Closure;
use Trama\Screen\Size;

/**
 * The title of a component: a text in its head, with its style.
 *
 * @internal Written with title() on the component.
 */
final readonly class Title
{
    public function __construct(
        public string $text,
        public TitleStyle $style = new TitleStyle,
    ) {}

    /**
     * A title, its style given by the function, which receives the style and
     * answers it changed.
     *
     * @param  ?Closure(TitleStyle): TitleStyle  $style
     */
    public static function of(string $text, ?Closure $style): self
    {
        return new self($text, Styled::by($style, new TitleStyle, 'title()'));
    }

    /**
     * What the view of a head receives.
     *
     * @internal
     */
    public function viewData(): TitleViewData
    {
        return new TitleViewData($this->text, $this->style->icon?->html(Size::Medium, 'trama-title-icon') ?? '', $this->style->description, $this->style->textClasses());
    }
}
