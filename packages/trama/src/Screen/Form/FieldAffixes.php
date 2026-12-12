<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Trama\Screen\Part\AffixStyle;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;

/**
 * Draws what stands inside the box of a field before and after its value: a
 * short text or an icon, only to be read.
 *
 * @internal
 */
final readonly class FieldAffixes
{
    /**
     * @param  Field<object>  $field
     * @return array{?Htmlable, ?Htmlable} before the value, and after it
     */
    public function of(Field $field): array
    {
        return [$this->drawn($field->affixAt(AffixPosition::Prefix)), $this->drawn($field->affixAt(AffixPosition::Suffix))];
    }

    /** An affix: its icon, then its text, in its colour and its size. */
    private function drawn(?AffixStyle $affix): ?Htmlable
    {
        if ($affix === null || ($affix->icon === null && $affix->text === null)) {
            return null;
        }

        $icon = $affix->icon === null ? '' : '<span class="trama-affix-icon" aria-hidden="true">'.$affix->icon->html(Size::Small).'</span>';
        $drawn = $icon.($affix->text === null ? '' : e($affix->text));
        $classes = trim(StyleClasses::color($affix->color).' '.StyleClasses::size($affix->size));

        return new HtmlString($classes === '' ? $drawn : '<span class="'.$classes.'">'.$drawn.'</span>');
    }
}
