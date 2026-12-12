<?php

declare(strict_types=1);

/*
 * Every option a project chains on a component answers a copy: no method
 * changes the object it is called on, so a chain never loses a call. The
 * configurations alone change in place: config() receives one and answers
 * it. A piece of a page answers itself from withPage(): it has nothing to
 * load, and is not changed.
 */

it('has no option that answers the object it changed, outside a configuration', function (): void {
    $source = dirname(__DIR__, 2).'/src';
    $changing = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = substr((string) $file, strlen($source) + 1);

        if (! str_ends_with($path, '.php') || str_ends_with($path, 'Config.php') || $path === 'Screen/Block/PieceBlock.php') {
            continue;
        }

        if (str_contains((string) file_get_contents((string) $file), 'return $this;')) {
            $changing[] = $path;
        }
    }

    expect($changing)->toBe([]);
});
