<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures;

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
     */
    public function answer(array $instead = []): void
    {
        Http::fake(fn (Request $request) => $this->response($request, $instead));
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
            $path === '/repos/acme/loom/commits' => 'repo-commits-loom',
            $path === '/repos/acme-ana/notes/commits' => 'repo-commits-notes',
            $path === '/repos/acme/loom/pulls' => 'repo-pulls-loom',
            $path === '/repos/acme-ana/notes/pulls' => 'repo-pulls-notes',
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
