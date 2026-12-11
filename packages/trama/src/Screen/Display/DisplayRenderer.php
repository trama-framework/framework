<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Screen\Badge;
use Trama\Screen\Block\ColumnsBlock;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Color;
use Trama\Screen\Grammar;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Page\ColumnsViewData;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Page\SectionViewData;
use Trama\Screen\Piece\CodePiece;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\SeparatorPiece;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * Draws the values of a display, laid out in its columns and sections with
 * the views a page draws them with: builds what its view receives and hands
 * it over as $data. A size, a colour and a weight become classes of the scale of
 * the panel, never a number of pixels.
 *
 * @internal
 */
final readonly class DisplayRenderer
{
    public function __construct(
        private Factory $view,
        private Translator $translator,
        private PageLayout $layout,
        private IconRenderer $icons,
        private CodeHighlighter $code,
    ) {}

    /**
     * The skeleton of a display that loads apart: what its function gave
     * with no record, laid out as it will be, each label as it will be and,
     * in the place of each text, a grey bar of the size the text will have.
     *
     * @param  list<Value|ColumnsBlock|SectionBlock|Piece>  $content  checked already
     */
    public function skeleton(array $content, string $loading, VerticalAlignment $alignment = VerticalAlignment::Top): View
    {
        return $this->render($content, $loading, $alignment);
    }

    /**
     * @param  list<Value|ColumnsBlock|SectionBlock|Piece>  $content  checked already
     * @param  ?string  $loading  for a skeleton, what a screen reader hears while the display loads
     * @param  VerticalAlignment  $alignment  where what it holds stands in the height it has left
     */
    public function render(array $content, ?string $loading = null, VerticalAlignment $alignment = VerticalAlignment::Top): View
    {
        /** @var view-string $view */
        $view = 'trama::display.index';

        return $this->view->make($view, ['data' => new DisplayViewData(
            content: $this->placed($content, false, $loading !== null),
            framed: ! DisplayContent::holdsASection($content),
            loading: $loading,
            verticalAlignment: strtolower($alignment->name),
        )]);
    }

    /**
     * The content as the view of the blocks of a page places it. Values
     * written one after the other are drawn together, side by side as many
     * as fit; in columns, each is a column of its own.
     *
     * @param  list<Value|ColumnsBlock|SectionBlock|Piece>  $content
     * @return list<ColumnsViewData|SectionViewData|Htmlable>
     */
    private function placed(array $content, bool $oneAColumn, bool $skeleton): array
    {
        $placed = [];
        $values = [];

        foreach ($content as $item) {
            // A value, or code: both are drawn as values.
            if ($item instanceof Value) {
                $values[] = $item;

                if ($oneAColumn) {
                    $placed[] = $this->values($values, $skeleton);
                    $values = [];
                }

                continue;
            }

            if ($values !== []) {
                $placed[] = $this->values($values, $skeleton);
                $values = [];
            }

            // A piece stands among the values, the width of its place; a separator is a line across.
            if ($item instanceof Piece) {
                $placed[] = new HtmlString($item instanceof SeparatorPiece ? $item->draw() : '<div class="trama-display-piece">'.$item->draw().'</div>');

                continue;
            }

            /** @var list<Value|ColumnsBlock|SectionBlock|Piece> $inside checked already */
            $inside = $item->blocks;

            $placed[] = $item instanceof ColumnsBlock
                ? new ColumnsViewData($this->layout->template($item), $this->placed($inside, true, $skeleton), $item->stretches)
                : new SectionViewData($item->title, $this->placed($inside, false, $skeleton), verticalAlignment: strtolower($item->verticalAlignment->name));
        }

        if ($values !== []) {
            $placed[] = $this->values($values, $skeleton);
        }

        return $placed;
    }

    /**
     * Values drawn together.
     *
     * @param  list<Value>  $values
     */
    private function values(array $values, bool $skeleton): Htmlable
    {
        $dash = $this->text('missing');

        /** @var view-string $view */
        $view = 'trama::display.values';

        return new HtmlString($this->view->make($view, ['data' => new DisplayValuesViewData(
            values: array_map(function (Value $value) use ($dash, $skeleton): DisplayValueViewData {
                $missing = $value->text === null || $value->text === '';
                // Code has no colour, weight, avatar or badge of its own: the ones of a plain value.
                $text = $value instanceof DisplayValue ? $value : null;

                return new DisplayValueViewData(
                    label: $value->label,
                    labelHidden: $value instanceof CodePiece && $value->isLabelHidden(),
                    text: $missing ? $dash : (string) $value->text,
                    missing: $missing,
                    classes: implode(' ', [
                        'trama-display-size-'.match ($value->resolvedSize()) {
                            Size::Small => 'small',
                            Size::Medium => 'medium',
                            Size::Large => 'large',
                            Size::ExtraLarge => 'extra-large',
                        },
                        'trama-display-weight-'.match ($text?->resolvedWeight() ?? Weight::Normal) {
                            Weight::Normal => 'normal',
                            Weight::Medium => 'medium',
                            Weight::Bold => 'bold',
                        },
                        // A missing value is muted, whatever its colour: the dash says nothing.
                        'trama-display-color-'.($missing ? 'muted' : match ($text?->resolvedColor() ?? Color::Default) {
                            Color::Default => 'default',
                            Color::Muted => 'muted',
                            Color::Primary => 'primary',
                            Color::Success => 'success',
                            Color::Warning => 'warning',
                            Color::Danger => 'danger',
                            Color::Info => 'info',
                        }),
                    ]),
                    // A skeleton has no picture yet: its grey bar stands for the text and the avatar.
                    avatar: $skeleton ? null : $text?->resolvedAvatar(),
                    // A missing value draws no badge: its short dash is what says it is missing.
                    badge: $missing || $text?->resolvedBadge() === null ? null : Badge::classOf($text->resolvedBadge()),
                    align: match ($value->resolvedHorizontalAlignment()) {
                        HorizontalAlignment::Left => 'left',
                        HorizontalAlignment::Center => 'center',
                        HorizontalAlignment::Right => 'right',
                    },
                    content: $skeleton || $missing ? null : ($value instanceof CodePiece ? new HtmlString($value->codeHtml($this->code)) : ($text === null ? null : $this->contentOf($text))),
                );
            }, $values),
            missingLabel: $this->text('missing_label'),
            skeleton: $skeleton,
        )])->render());
    }

    /**
     * What is drawn in the place of the text of a value, or null for the
     * text: an icon, with the text for a screen reader.
     */
    private function contentOf(DisplayValue $value): ?Htmlable
    {
        if ($value->resolvedGrammar() !== Grammar::Plain) {
            throw new LogicException("The value [{$value->label}] of a display has grammar(), which is of code: write it as \$display->code('{$value->label}', ...)->grammar(...).");
        }

        $entries = $value->resolvedEntries();

        if ($entries !== null) {
            return $this->entries(...$entries);
        }

        $icon = $value->resolvedIcon();
        $swatch = $value->resolvedSwatch();
        $image = $value->resolvedImage();

        if ($image !== null) {
            if ($icon !== null || $swatch !== null || $value->resolvedAvatar() !== null) {
                throw new LogicException("The value [{$value->label}] of a display has an image and ".($icon !== null ? 'an icon' : ($swatch !== null ? 'a swatch' : 'an avatar')).'. An image takes the place of the text: write one of them.');
            }

            return new HtmlString($image->toHtml());
        }

        if ($icon === null && $swatch === null) {
            return null;
        }

        if ($icon !== null && $swatch !== null) {
            throw new LogicException("The value [{$value->label}] of a display has both an icon and a swatch. An icon takes the place of the text, and a swatch stands before it: write one of them.");
        }

        if ($value->resolvedAvatar() !== null) {
            throw new LogicException("The value [{$value->label}] of a display has both ".($icon === null ? 'a swatch' : 'an icon').' and an avatar. '.($icon === null ? 'Each stands before the text' : 'An icon takes the place of the text, and an avatar stands before it').': write one of them.');
        }

        if ($icon === null) {
            $badge = $value->resolvedBadge();
            $text = e((string) $value->text);

            return new HtmlString('<span class="trama-with-swatch">'.$swatch->toHtml().($badge === null ? $text : '<span class="'.Badge::classOf($badge).'">'.$text.'</span>').'</span>');
        }

        $size = match ($value->resolvedSize()) {
            Size::Small => IconSize::Small,
            Size::Medium => IconSize::Medium,
            Size::Large, Size::ExtraLarge => IconSize::Large,
        };

        return new HtmlString($this->icons->render($icon, $size, 'trama-value-icon')->toHtml().'<span class="fi-sr-only">'.e((string) $value->text).'</span>');
    }

    /**
     * Keys and values as two columns, a key and its value in each line, and
     * a last line that says how many more there are.
     *
     * @param  array<array-key, scalar|null>  $shown
     */
    private function entries(array $shown, int $more): Htmlable
    {
        $lines = '';

        foreach ($shown as $key => $entry) {
            $text = match (true) {
                $entry === null || $entry === '' => '<span aria-hidden="true">'.e($this->text('missing')).'</span><span class="fi-sr-only">'.e($this->text('missing_label')).'</span>',
                is_bool($entry) => $entry ? 'true' : 'false',
                default => e((string) $entry),
            };

            $lines .= '<div class="trama-key-value"><dt class="trama-key">'.e((string) $key).'</dt><dd class="trama-key-value-text">'.$text.'</dd></div>';
        }

        $rest = $more === 0 ? '' : '<p class="trama-key-values-more">'.e(str_replace(':count', (string) $more, $this->text('more'))).'</p>';

        return new HtmlString('<dl class="trama-key-values">'.$lines.'</dl>'.$rest);
    }

    private function text(string $key): string
    {
        $text = $this->translator->get("trama::display.{$key}");

        return is_string($text) ? $text : $key;
    }
}
