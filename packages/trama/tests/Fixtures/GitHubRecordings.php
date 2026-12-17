<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures;

use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use LogicException;

/**
 * The recorded answers of GitHub the tests of the demo run over, and a fake
 * of its API made of them: no test ever asks GitHub.
 */
final class GitHubRecordings
{
    /**
     * One recorded answer, by the name of its file.
     *
     * @return array{documented_at: string, request: array{string, string, array<string, string>}, status: int, headers: array<string, string>, body: array<array-key, mixed>}
     */
    public function of(string $name): array
    {
        /** @var array{documented_at: string, request: array{string, string, array<string, string>}, status: int, headers: array<string, string>, body: array<array-key, mixed>} $recording */
        $recording = require __DIR__."/../../../../demo/tests/GitHub/recordings/{$name}.php";

        return $recording;
    }

    /** Every recording there is, by the name of its file. */
    public function names(): array
    {
        $names = [];

        foreach (glob(__DIR__.'/../../../../demo/tests/GitHub/recordings/*.php') ?: [] as $file) {
            if (! str_starts_with(basename($file), '_')) {
                $names[] = basename($file, '.php');
            }
        }

        return $names;
    }

    /**
     * Stands where GitHub is: each call is answered with the recording its
     * address and its query ask for, and a call nothing was recorded for
     * fails the test.
     *
     * @param  array<string, string>  $instead  a path of the API => the recording that answers it, whatever the query: to make a call fail
     * @param  array<string, int>  $slow  a path of the API => how many milliseconds its answer waits before it leaves: an API that answers slowly
     * @param  ?Closure(string, float): void  $answered  told the path of each call, and the moment its answer left, in milliseconds since 1970
     */
    public function answer(array $instead = [], array $slow = [], ?Closure $answered = null): void
    {
        Http::fake(function (Request $request) use ($instead, $slow, $answered) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);

            // The server of the browser tests answers in this one process: the wait holds it, as a slow API holds a block.
            if (isset($slow[$path])) {
                usleep($slow[$path] * 1000);
            }

            $response = $this->response($request, $instead);
            $answered?->__invoke($path, microtime(true) * 1000);

            return $response;
        });
    }

    /**
     * The recorded answer to one call to GitHub, as answer() gives it.
     *
     * @param  array<string, string>  $instead  a path of the API => the recording that answers it, whatever the query
     */
    public function response(Request $request, array $instead = []): mixed
    {
        $path = (string) parse_url($request->url(), PHP_URL_PATH);
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        $name = $instead[$path] ?? match (true) {
            $path === '/login/oauth/access_token' => ($request->data()['code'] ?? '') === 'a-good-code' ? 'oauth-access-token' : 'oauth-bad-code',
            $path === '/user' => 'user',
            $path === '/user/orgs' => 'user-orgs',
            $path === '/orgs/acme/repos' => 'orgs-acme-repos',
            $path === '/repos/acme/loom/issues' => 'repo-issues-loom',
            $path === '/repos/acme/loom' => 'repos-acme-loom',
            $path === '/repos/acme/loom/readme' => 'repos-acme-loom-readme',
            // A search is answered by what it asks, its q, and not only by its path.
            $path === '/search/commits' => match (true) {
                str_contains((string) ($query['q'] ?? ''), 'author-date:>') => 'search-commits-week',
                str_contains((string) ($query['q'] ?? ''), 'repo:acme-ana/notes') => 'search-commits-notes',
                in_array($query['q'] ?? '', ['author:acme-ana', 'author:acme-ana repo:acme/loom'], true) => 'search-commits',
                default => throw new LogicException("Nothing was recorded for the search of commits [{$request->url()}]."),
            },
            $path === '/search/issues' => match (true) {
                str_contains((string) ($query['q'] ?? ''), 'review-requested:acme-ana') => 'search-issues-reviews',
                str_starts_with((string) ($query['q'] ?? ''), 'type:pr ') && str_ends_with((string) ($query['q'] ?? ''), ' author:acme-ana') => 'search-issues-prs',
                default => throw new LogicException("Nothing was recorded for the search of issues [{$request->url()}]."),
            },
            $path === '/users/acme-ana/events' => 'user-events',
            $path === '/user/repos' => match (true) {
                ($query['sort'] ?? '') === 'pushed' && ($query['direction'] ?? '') === 'desc' && ($query['per_page'] ?? '') === '6' => 'user-repos-recent',
                ($query['affiliation'] ?? '') === 'owner' => 'user-repos-owned',
                ($query['visibility'] ?? '') === 'private' => 'user-repos-single-page',
                ($query['page'] ?? '') === '2' => 'user-repos-middle-page',
                ($query['page'] ?? '') === '3' => 'user-repos-last-page',
                default => 'user-repos-first-page',
            },
            $path === '/issues' => match (true) {
                ($query['filter'] ?? '') === 'mentioned' => 'issues-none',
                ($query['state'] ?? '') === 'closed' => 'issues-closed-created',
                default => 'issues-open',
            },
            default => throw new LogicException("Nothing was recorded for [{$request->method()} {$request->url()}]."),
        };

        $recording = $this->of($name);

        return Http::response($recording['body'], $recording['status'], ['Content-Type' => 'application/json; charset=utf-8', ...$recording['headers']]);
    }
}
