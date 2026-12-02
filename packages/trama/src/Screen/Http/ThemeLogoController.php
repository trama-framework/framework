<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Instantiator;
use Trama\Screen\Theme\TramaTheme;

/**
 * Serves the logo that a theme brings, in its light or its dark version.
 *
 * @internal
 */
final readonly class ThemeLogoController
{
    public function __construct(
        private Instantiator $instantiator,
        private Application $application,
    ) {}

    public function __invoke(Request $request): BinaryFileResponse
    {
        $themeClass = $request->route('themeClass');

        if (! is_string($themeClass) || ! is_a($themeClass, TramaTheme::class, true)) {
            throw new NotFoundHttpException;
        }

        $logo = $this->instantiator->make($themeClass)->logo();

        $file = match ($request->route('version')) {
            'light' => $logo?->light,
            'dark' => $logo?->dark,
            default => null,
        };

        if ($file === null) {
            throw new NotFoundHttpException;
        }

        $path = $this->application->basePath($file);

        if (! is_file($path)) {
            throw new NotFoundHttpException("The logo file [{$file}] of the theme does not exist.");
        }

        return new BinaryFileResponse($path, 200, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
