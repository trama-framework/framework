<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Picture;
use Trama\Screen\Screen;
use Trama\Screen\Service\HasAspectRatio;
use Trama\Screen\Service\HasHeight;
use Trama\Screen\Service\HasShape;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\HasWidth;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Shape;
use Trama\Screen\Size;

/**
 * A picture at an address. size() gives it a height of the scale of the
 * panel; width() and height() give it a measure written as CSS writes a
 * length, and win over size() for their side. With one measure, the picture
 * keeps its proportion: with width('100%') and no height it is as wide as
 * what holds it and as tall as its proportion asks. With both, a width and
 * a height or a width and a size, it fills that box and is cut where it
 * does not fit, never stretched: a logo that must be seen whole says one
 * measure only. aspectRatio() gives its width to its height, as CSS writes
 * aspect-ratio: with one measure it is a box too, filled and cut the same
 * way, and both measures win over it. A measure written always holds, as in
 * CSS, also where the room is narrower; with no width written, an image is
 * never wider than what holds it. shape() cuts its corners, slightly
 * rounded with none said.
 *
 * While the file of the picture loads, its box is a skeleton, grey as the
 * one of a block. The box is known before the picture arrives with both
 * measures, or one measure and a proportion, and nothing moves then; with
 * one measure or a size alone, the other side is as long as the height of
 * the scale until the picture arrives. The alternative is read by a screen
 * reader, and seen where the picture does not load. With no address,
 * nothing is drawn, and no skeleton.
 */
final readonly class ImagePiece implements DrawnInAPlace, Labelled
{
    use DrawsItsLabel;
    use HasAspectRatio;
    use HasHeight;
    use HasShape;
    use HasSize;
    use HasWidth;
    use PlacedInAGrid;

    /** @var ByScreen<?Size> the height of the picture on the scale of the panel, on every screen and from each screen written; null is the one of the place */
    public ByScreen $size;

    /** @var ByScreen<?string> its width as CSS writes it, on every screen and from each screen written; null is the one its proportion asks */
    public ByScreen $width;

    /** @var ByScreen<?string> its height as CSS writes it, on every screen and from each screen written; null is the one of its size, or the one its proportion asks */
    public ByScreen $height;

    /** @var ByScreen<?string> its width to its height as CSS writes it, on every screen and from each screen written; null is the one of the picture */
    public ByScreen $aspectRatio;

    /** @var ByScreen<?Shape> the shape it is cut to, on every screen and from each screen written; null is slightly rounded corners */
    public ByScreen $shape;

    public function __construct(
        public ?string $url,
        public string $alternative,
        public ?Label $label = null,
    ) {
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        /** @var ByScreen<?string> $measure */
        $measure = new ByScreen(null);
        /** @var ByScreen<?Shape> $shape */
        $shape = new ByScreen(null);

        $this->size = $size;
        $this->width = $measure;
        $this->height = $measure;
        $this->aspectRatio = $measure;
        $this->shape = $shape;
    }

    /**
     * The picture, at the height of the place unless a size or a measure
     * was said, and with what was said from each screen.
     *
     * @internal
     */
    public function drawAt(Size $placeSize): string
    {
        [$width, $widths] = StyleClasses::measure('width', $this->width);
        [, $heights] = StyleClasses::measure('height', $this->height);
        [$ratio, $ratios] = StyleClasses::measure('ratio', $this->aspectRatio);

        $classes = array_filter([$this->heightClasses($placeSize), $width, $ratio, StyleClasses::shape($this->shape)], static fn (string $class): bool => $class !== '');
        $style = array_filter([$widths, $heights, $ratios], static fn (string $one): bool => $one !== '');

        return Picture::of($this->url, $this->alternative)?->toHtml(implode(' ', $classes), implode('; ', $style)) ?? '';
    }

    public function drawn(): string
    {
        return $this->drawAt(Size::Small);
    }

    /** On a page, an image is large unless a size or a measure is said. */
    public function drawIn(Place $place): ?string
    {
        return $place === Place::Page ? '<div class="trama-piece-image">'.$this->drawAt(Size::Large).'</div>' : null;
    }

    /**
     * The classes of its height on every screen and from each screen where
     * it changes: a height written wins from its screen up; under it the
     * size said; and with neither, the proportion of the picture from where
     * a width is written, and the height of the place before that. The
     * height of the place is always said on every screen with no size: it
     * is the scale the skeleton of the picture takes for a side not known.
     */
    private function heightClasses(Size $placeSize): string
    {
        $sizes = $this->size->written();
        $widths = $this->width->written();
        $heights = $this->height->written();
        $classes = [];
        $measured = $sized = $wide = false;

        foreach (['base', ...array_map(static fn (Screen $screen): string => $screen->key(), Screen::cases())] as $screen) {
            $prefix = $screen === 'base' ? 'trama-' : 'trama-'.$screen.'-';

            // On every screen, the scale first: the size said, or the one of the place. A measure written after it wins.
            if ($screen === 'base') {
                $classes[] = $prefix.'picture-'.($sizes[$screen] ?? $placeSize)->key();
            }

            $classes[] = match (true) {
                isset($heights[$screen]) => $prefix.'height',
                $measured => '',
                isset($sizes[$screen]) => $screen === 'base' ? '' : $prefix.'picture-'.$sizes[$screen]->key(),
                $sized => '',
                // A width alone: the height of the place undone, where the width is first written.
                isset($widths[$screen]) && ! $wide => $prefix.'picture-auto',
                default => '',
            };

            $measured = $measured || isset($heights[$screen]);
            $sized = $sized || isset($sizes[$screen]);
            $wide = $wide || isset($widths[$screen]);
        }

        return implode(' ', array_filter($classes, static fn (string $class): bool => $class !== ''));
    }
}
