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
 * Serves one font file that a theme brings.
 *
 * @internal
 */
final readonly class ThemeFontController
{
    public function __construct(
        private Instantiator $instantiator,
        private Application $application,
    ) {}

    public function __invoke(Request $request): BinaryFileResponse
    {
        $themeClass = $request->route('themeClass');
        $index = $request->route('index');

        if (! is_string($themeClass) || ! is_a($themeClass, TramaTheme::class, true) || ! is_string($index)) {
            throw new NotFoundHttpException;
        }

        $fontFile = $this->instantiator->make($themeClass)->fontFiles()[(int) $index] ?? null;

        if ($fontFile === null) {
            throw new NotFoundHttpException;
        }

        $path = $this->application->basePath($fontFile->path);

        if (! is_file($path)) {
            throw new NotFoundHttpException("The font file [{$fontFile->path}] of the theme does not exist.");
        }

        return new BinaryFileResponse($path, 200, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
