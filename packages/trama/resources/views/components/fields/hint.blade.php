{{--
    The (i) of a field: what the project says of it, and under that what Trama says of it (that a list shows its
    first ones), in the tooltip of Trama. A screen reader hears the text as the description of the (i). Next to the
    label, or inside the box when the label is.

    $field   Trama\Screen\Form\FieldViewData
    $note    optional: what Trama says of the field
--}}
@props(['field', 'note' => null])

@php
    use Trama\Inherited\Support\Icons\Heroicon;

    use function Trama\Inherited\Support\generate_icon_html;

    $text = implode("\n", array_filter([$field->hint, $note], static fn (?string $line): bool => $line !== null && $line !== ''));
@endphp

@if ($text !== '')
<button type="button" @class(['trama-hint', 'trama-hint-inside' => $field->labelInside]) data-trama-tooltip="{{ $text }}" @if ($field->hintClasses !== '') data-trama-tooltip-class="{{ $field->hintClasses }}" @endif aria-describedby="{{ $field->name }}-hint"><span class="fi-sr-only">{{ __('trama::fields.hint', ['label' => $field->label]) }}</span>{{ generate_icon_html(Heroicon::InformationCircle) }}</button><span id="{{ $field->name }}-hint" class="fi-sr-only">{{ $text }}</span>
@endif
