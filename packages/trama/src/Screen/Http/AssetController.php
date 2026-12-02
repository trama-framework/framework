<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Screen\Assets\AssetFiles;

/**
 * Serves one built front-end file of the framework.
 *
 * @internal
 */
final readonly class AssetController
{
    private const array CONTENT_TYPES = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8',
        'woff2' => 'font/woff2',
    ];

    public function __construct(private AssetFiles $assets) {}

    public function __invoke(string $file): BinaryFileResponse
    {
        $path = $this->assets->path($file);
        $contentType = self::CONTENT_TYPES[pathinfo($file, PATHINFO_EXTENSION)] ?? null;

        if ($path === null || $contentType === null) {
            throw new NotFoundHttpException;
        }

        return new BinaryFileResponse($path, 200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
