<?php

declare(strict_types=1);

namespace Trama\Tests\Browser;

use GdImage;
use RuntimeException;

/**
 * Compares a picture just taken with the one kept under tests/Browser/pictures.
 *
 * It is strict on purpose: one changed letter fails. That only works because
 * every picture is taken inside the same image, with the same browser and the
 * same fonts. The comparison of the browser plugin lets a few hundred pixels
 * differ, which is more than a wrong label.
 */
final readonly class PictureComparison
{
    /**
     * How far one channel of a pixel may move and still be the same pixel.
     * It absorbs the rounding of smoothed edges and nothing a person would see.
     */
    private const int SAME_PIXEL = 40;

    public function __construct(
        private string $keptDirectory,
        private string $failedDirectory,
        private bool $takeAgain,
    ) {}

    /**
     * Null when the picture is the kept one, or what is wrong with it.
     */
    public function difference(string $name, string $taken): ?string
    {
        $kept = $this->keptDirectory.'/'.$name.'.png';

        if ($this->takeAgain) {
            $this->write($kept, $taken);

            return null;
        }

        if (! is_file($kept)) {
            return "There is no kept picture for [{$name}]. Take it with: make screenshots";
        }

        $expected = (string) file_get_contents($kept);

        if ($expected === $taken) {
            return null;
        }

        $changed = $this->changedPixels($this->image($expected), $this->image($taken));

        if ($changed === 0) {
            return null;
        }

        $failed = $this->failedDirectory.'/'.$name.'.png';
        $this->write($failed, $taken);

        $pixels = $changed === null ? 'The size of the page changed' : "{$changed} pixels changed";

        return "{$pixels} in [{$name}]. Kept: {$kept}. Taken now: {$failed}. "
            .'If the change is meant, take the pictures again with: make screenshots';
    }

    /**
     * Null when the two pictures do not have the same size.
     */
    private function changedPixels(GdImage $expected, GdImage $taken): ?int
    {
        $width = imagesx($expected);
        $height = imagesy($expected);

        if ($width !== imagesx($taken) || $height !== imagesy($taken)) {
            return null;
        }

        $changed = 0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $a = (int) imagecolorat($expected, $x, $y);
                $b = (int) imagecolorat($taken, $x, $y);

                if ($a === $b) {
                    continue;
                }

                if (
                    abs((($a >> 16) & 0xFF) - (($b >> 16) & 0xFF)) > self::SAME_PIXEL
                    || abs((($a >> 8) & 0xFF) - (($b >> 8) & 0xFF)) > self::SAME_PIXEL
                    || abs(($a & 0xFF) - ($b & 0xFF)) > self::SAME_PIXEL
                ) {
                    $changed++;
                }
            }
        }

        return $changed;
    }

    private function image(string $png): GdImage
    {
        $image = imagecreatefromstring($png);

        if ($image === false) {
            throw new RuntimeException('A picture could not be read as an image.');
        }

        imagepalettetotruecolor($image);

        return $image;
    }

    private function write(string $path, string $png): void
    {
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $png);
    }
}
