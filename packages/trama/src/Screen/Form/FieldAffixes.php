<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;

/**
 * Draws what stands inside the box of a field before and after its value: a
 * short text or an icon, only to be read.
 *
 * @internal
 */
final readonly class FieldAffixes
{
    public function __construct(private IconRenderer $icons) {}

    /**
     * @param  Field<object>  $field
     * @return array{?Htmlable, ?Htmlable} before the value, and after it
     */
    public function of(Field $field): array
    {
        return [$this->drawn($field->resolvedPrefix()), $this->drawn($field->resolvedSuffix())];
    }

    /**
     * @param  array{text: ?string, icon: ?Icon}  $affix
     */
    private function drawn(array $affix): ?Htmlable
    {
        if ($affix['icon'] !== null) {
            return new HtmlString('<span class="trama-affix-icon" aria-hidden="true">'.$this->icons->render($affix['icon'], IconSize::Small)->toHtml().'</span>');
        }

        return $affix['text'] === null ? null : new HtmlString(e($affix['text']));
    }
}
