<?php

declare(strict_types=1);

namespace Trama\Screen\Assets;

use Illuminate\Contracts\Routing\UrlGenerator;
use RuntimeException;

/**
 * The built front-end files of the framework (packages/trama/dist).
 *
 * They are served by a route of the framework. An application does not
 * publish or copy them.
 *
 * @internal
 */
final readonly class AssetFiles
{
    public function __construct(
        private UrlGenerator $url,
        private string $directory,
    ) {}

    /**
     * The address of a file, with a version that changes when the file changes.
     */
    public function url(string $file): string
    {
        $path = $this->path($file);

        if ($path === null) {
            throw new RuntimeException(
                "The front-end file [{$file}] of Trama is not built. Run \"make assets\" in the repository."
            );
        }

        return $this->url->route('trama.asset', ['file' => $file, 'v' => substr((string) hash_file('xxh3', $path), 0, 12)]);
    }

    /**
     * The path of a file on disk, or null when it is not one of the built files.
     */
    public function path(string $file): ?string
    {
        $directory = realpath($this->directory);
        $path = realpath($this->directory.'/'.$file);

        if ($directory === false || $path === false || ! is_file($path)) {
            return null;
        }

        return str_starts_with($path, $directory.DIRECTORY_SEPARATOR) ? $path : null;
    }
}
