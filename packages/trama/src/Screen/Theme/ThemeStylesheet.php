<?php

declare(strict_types=1);

namespace Trama\Screen\Theme;

use Illuminate\Contracts\Routing\UrlGenerator;
use Trama\Inherited\Support\Colors\ColorManager;

/**
 * Turns a theme into the CSS variables that the inherited styles read.
 *
 * It is the only place that knows the variable names of the inherited CSS.
 *
 * @internal
 */
final readonly class ThemeStylesheet
{
    /** The typefaces that come with the framework: family, file, weights, unicode range. */
    private const array BUNDLED_FONTS = [
        ['Inter', 'fonts/inter.woff2', '100 900', 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD'],
        ['Inter', 'fonts/inter-ext.woff2', '100 900', 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF'],
        ['JetBrains Mono', 'fonts/jetbrains-mono.woff2', '100 800', 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD'],
        ['JetBrains Mono', 'fonts/jetbrains-mono-ext.woff2', '100 800', 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF'],
    ];

    /** The corner sizes of the inherited CSS, in rem, at CornerRadius::Medium. */
    private const array CORNERS = ['sm' => 0.25, 'md' => 0.375, 'lg' => 0.5, 'xl' => 0.75];

    public function __construct(
        private ColorManager $colors,
        private UrlGenerator $url,
    ) {}

    /**
     * @param  list<string>  $fontUrls  the address of each font file of the theme, in the order of fontFiles()
     */
    public function css(TramaTheme $theme, array $fontUrls): string
    {
        return implode("\n", [
            ...$this->fontFaces($theme, $fontUrls),
            ':root{'.implode(';', [
                ...$this->colorVariables($theme),
                "--font-family:'{$this->fontName($theme->bodyFont())}'",
                "--font-family-heading:'{$this->fontName($theme->headingFont())}'",
                "--font-family-mono:'{$this->fontName($theme->codeFont())}'",
                '--sidebar-width:20rem',
                '--sidebar-collapsed-width:4.5rem',
                ...$this->cornerVariables($theme->cornerRadius()),
            ]).'}',
            ...($theme->hasShadows() ? [] : ['*,::before,::after{--tw-shadow:0 0 #0000 !important}']),
        ]);
    }

    /**
     * The inherited components choose their text colour from the registered
     * colours, so the theme is registered with them before it is printed.
     *
     * @return list<string>
     */
    private function colorVariables(TramaTheme $theme): array
    {
        $this->colors->register([
            'primary' => $theme->primaryColor()->shades(),
            'gray' => $theme->grayColor()->shades(),
        ]);

        $variables = [];

        foreach ($this->colors->getColors() as $name => $shades) {
            foreach ($shades as $shade => $color) {
                $variables[] = "--{$name}-{$shade}:{$color}";
            }
        }

        return $variables;
    }

    /**
     * @return list<string>
     */
    private function cornerVariables(CornerRadius $cornerRadius): array
    {
        $factor = match ($cornerRadius) {
            CornerRadius::None => 0.0,
            CornerRadius::Small => 0.5,
            CornerRadius::Medium => null,
            CornerRadius::Large => 1.5,
        };

        if ($factor === null) {
            return [];
        }

        $variables = [];

        foreach (self::CORNERS as $size => $rem) {
            $variables[] = "--radius-{$size}:".($rem * $factor).'rem';
        }

        return $variables;
    }

    /**
     * @param  list<string>  $fontUrls
     * @return list<string>
     */
    private function fontFaces(TramaTheme $theme, array $fontUrls): array
    {
        $faces = [];

        foreach (self::BUNDLED_FONTS as [$family, $file, $weights, $range]) {
            $url = $this->url->route('trama.asset', ['file' => $file]);

            $faces[] = "@font-face{font-family:'{$family}';font-style:normal;font-display:swap;font-weight:{$weights};src:url('{$url}') format('woff2');unicode-range:{$range}}";
        }

        foreach ($theme->fontFiles() as $index => $fontFile) {
            if (! isset($fontUrls[$index])) {
                continue;
            }

            $faces[] = "@font-face{font-family:'{$this->fontName($fontFile->family)}';font-style:normal;font-display:swap;font-weight:{$fontFile->weight};src:url('{$fontUrls[$index]}')}";
        }

        return $faces;
    }

    /**
     * A font name is written by the project, but it is printed inside a style tag.
     */
    private function fontName(string $name): string
    {
        return (string) preg_replace('/[^A-Za-z0-9 _-]/', '', $name);
    }
}
