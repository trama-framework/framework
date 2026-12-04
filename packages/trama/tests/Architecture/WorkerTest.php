<?php

declare(strict_types=1);

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\Request;
use Trama\Data\Api\Apis;
use Trama\Data\Environment;
use Trama\Data\Session;
use Trama\Screen\Assets\AssetFiles;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\TestCase;

uses(TestCase::class);

/*
 * A panel can run on a server that keeps the application in memory and serves
 * many requests with it. Anything kept between two requests is then shared by
 * two people. These tests keep the code of Trama free of such places.
 *
 * The inherited code is not covered: it is read by hand, and its state is
 * listed in inherited/README.md.
 */

/**
 * @return list<string>
 */
function filesOfTrama(): array
{
    $files = [];

    $all = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src', FilesystemIterator::SKIP_DOTS));

    foreach ($all as $file) {
        if ($file instanceof SplFileInfo && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

/**
 * The classes a class asks for when it is built, and the ones those ask for.
 *
 * @param  class-string  $class
 * @param  array<string, true>  $seen
 * @return array<string, true>
 */
function everythingBuiltWith(string $class, array $seen = []): array
{
    $constructor = (new ReflectionClass($class))->getConstructor();

    foreach ($constructor?->getParameters() ?? [] as $parameter) {
        $type = $parameter->getType();
        $name = $type instanceof ReflectionNamedType && ! $type->isBuiltin() ? $type->getName() : null;

        if ($name === null || isset($seen[$name])) {
            continue;
        }

        $seen[$name] = true;

        if (class_exists($name)) {
            $seen = everythingBuiltWith($name, $seen);
        }
    }

    return $seen;
}

/*
 * What the container keeps for the life of the application. Each one is here
 * with the reason it is safe to share between people.
 */
const KEPT_BY_THE_CONTAINER = [
    AssetFiles::class => 'The addresses of the CSS and JavaScript files, the same for everybody.',
    Environment::class => 'The environment variables, the same for everybody.',
];

it('keeps nothing in a static property', function (): void {
    $found = [];

    foreach (filesOfTrama() as $file) {
        $tokens = PhpToken::tokenize((string) file_get_contents($file));

        foreach ($tokens as $index => $token) {
            if (! $token->is(T_STATIC)) {
                continue;
            }

            // What follows "static", past spaces and a type: a variable means a static property or a static variable.
            for ($next = $index + 1; isset($tokens[$next]); $next++) {
                if ($tokens[$next]->is([T_WHITESPACE, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_ARRAY]) || in_array($tokens[$next]->text, ['?', '|'], true)) {
                    continue;
                }

                if ($tokens[$next]->is(T_VARIABLE)) {
                    $found[] = basename($file).':'.$token->line;
                }

                break;
            }
        }
    }

    expect($found)->toBe([]);
});

it('keeps in the container only what is listed here', function (): void {
    $kept = [];

    foreach (filesOfTrama() as $file) {
        $code = (string) file_get_contents($file);

        if (preg_match_all('/->(?:singleton|scoped|instance)\(\s*\\\\?([A-Za-z\\\\]+)::class/', $code, $matches) > 0) {
            $kept = [...$kept, ...$matches[1]];
        }
    }

    $listed = array_map(
        static fn (string $class): string => substr((string) strrchr('\\'.$class, '\\'), 1),
        array_keys(KEPT_BY_THE_CONTAINER),
    );

    sort($kept);
    sort($listed);

    expect($kept)->toBe($listed);
});

it('builds what the container keeps without anything of one request', function (string $class): void {
    expect(everythingBuiltWith($class))
        ->not->toHaveKey(Session::class)
        ->not->toHaveKey(Apis::class)
        ->not->toHaveKey(Request::class);
})->with(array_keys(KEPT_BY_THE_CONTAINER));

/*
 * Who is signed in is never in the container. One request can carry blocks of
 * several panels, each with its own session, so a session the container hands
 * out would be the session of one of them, given to all. A source receives
 * the session from whoever builds it.
 */
it('never binds the session in the container, and never asks the container for it', function (): void {
    $found = [];

    foreach (filesOfTrama() as $file) {
        $code = (string) file_get_contents($file);

        if (preg_match('/(?:bind|bindIf|singleton|scoped|instance|extend|make|makeWith|get|resolve|app)\(\s*\\\\?(?:[A-Za-z]+\\\\)*Session::class/', $code) === 1) {
            $found[] = basename($file);
        }
    }

    expect($found)->toBe([])
        ->and(app()->bound(Session::class))->toBeFalse();
});

it('cannot build from the container what needs to know who is signed in', function (string $class): void {
    expect(fn () => app()->make($class))->toThrow(BindingResolutionException::class);
})->with([Session::class, Apis::class, CustomerSource::class]);

/*
 * A controller, and what it is built with, can be kept with its route and
 * serve many requests. So nothing is built with the request: whatever needs
 * it receives it in the method that serves one.
 */
it('builds nothing with the request', function (): void {
    $found = [];

    foreach (filesOfTrama() as $file) {
        if (preg_match('/function __construct\([^{;]*\bRequest \$/s', (string) file_get_contents($file)) === 1) {
            $found[] = basename($file);
        }
    }

    expect($found)->toBe([]);
});
