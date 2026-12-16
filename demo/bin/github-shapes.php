<?php

declare(strict_types=1);

/*
 * Asks the real API of GitHub and compares the shape of what it answers with
 * the answers recorded in demo/tests/GitHub/recordings, which the tests of
 * the panel over GitHub run over. It runs on a schedule, never in the tests.
 *
 * It needs a token of an account of GitHub, in SHAPES_GITHUB_TOKEN. Without
 * it, it says so and ends well: a copy of the repository has no such token.
 * It prints names of fields and never a value of what the account sees.
 *
 * A shape matches when every field of the recording is in the real answer,
 * with the same kind of value, or with null on one of the two sides. A field
 * the real answer has and the recording does not is no fault: a recording
 * keeps what the application reads.
 */

const API = 'https://api.github.com';
const API_VERSION = '2026-03-10';

$token = getenv('SHAPES_GITHUB_TOKEN');

if (! is_string($token) || $token === '') {
    echo "::notice::SHAPES_GITHUB_TOKEN is not set: the recordings of GitHub were not compared with the real API.\n";

    exit(0);
}

/**
 * @param  array<string, string>  $query
 * @return array{int, array<string, string>, mixed}
 */
$ask = static function (string $path, array $query, string $token): array {
    $context = stream_context_create(['http' => [
        'method' => 'GET',
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 20,
        'header' => implode("\r\n", [
            "Authorization: Bearer {$token}",
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: '.API_VERSION,
            'User-Agent: shape-check',
        ]),
    ]]);

    $body = file_get_contents(API.$path.($query === [] ? '' : '?'.http_build_query($query)), false, $context);
    $status = 0;
    $headers = [];

    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $found) === 1) {
            $status = (int) $found[1];
        } elseif (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))] = trim($value);
        }
    }

    return [$status, $headers, json_decode($body === false ? '' : $body, true)];
};

$kind = static fn (mixed $value): string => match (true) {
    $value === null => 'null',
    is_bool($value) => 'boolean',
    is_int($value), is_float($value) => 'number',
    is_string($value) => 'text',
    is_array($value) && ($value === [] || array_is_list($value)) => 'list',
    default => 'object',
};

/**
 * What differs between a recorded value and a real one, as sentences. Never a value.
 *
 * @return list<string>
 */
$differences = static function (mixed $recorded, mixed $real, string $at) use (&$differences, $kind): array {
    $one = $kind($recorded);
    $other = $kind($real);

    if ($one === 'null' || $other === 'null') {
        return [];
    }

    if ($one !== $other) {
        return ["{$at}: recorded as {$one}, answered as {$other}"];
    }

    if ($one === 'list') {
        return $recorded === [] || $real === [] ? [] : $differences($recorded[0], $real[0], "{$at}[]");
    }

    if ($one !== 'object') {
        return [];
    }

    $found = [];

    foreach ($recorded as $name => $value) {
        $found = array_key_exists($name, $real)
            ? [...$found, ...$differences($value, $real[$name], "{$at}.{$name}")]
            : [...$found, "{$at}.{$name}: recorded, and not answered"];
    }

    return $found;
};

$recording = static fn (string $name): array => require __DIR__."/../tests/GitHub/recordings/{$name}.php";

$faults = [];
$compared = 0;

// A list is compared by its first record, and by its Link header when it has more than one page.
foreach (['user-repos-first-page' => ['/user/repos', ['per_page' => '1']], 'issues-open' => ['/issues', ['filter' => 'all', 'state' => 'all', 'per_page' => '1']]] as $name => [$path, $query]) {
    [$status, $headers, $body] = $ask($path, $query, $token);

    if ($status !== 200 || ! is_array($body) || ! array_is_list($body)) {
        $faults[] = "{$name}: GET {$path} answered {$status}, and not a list";

        continue;
    }

    if ($body === []) {
        echo "::notice::{$name}: the account has nothing at {$path}, so its shape was not compared.\n";

        continue;
    }

    $faults = [...$faults, ...array_map(static fn (string $fault): string => "{$name}: {$fault}", $differences($recording($name)['body'][0], $body[0], 'record'))];
    $compared++;

    if (isset($headers['link']) && preg_match('/<[^>]+[?&]page=\d+[^>]*>;\s*rel="next"/', $headers['link']) !== 1) {
        $faults[] = "{$name}: the Link header no longer says the next page as <address with page=N>; rel=\"next\"";
    }
}

// The lists that are asked of one repository, or of one organisation: of the first the account has. A token that
// sees none says so, and they are not compared. The scope "read:org" is needed for the organisations.
$compareFirst = static function (string $name, string $path, array $query) use ($ask, $token, $recording, $differences): array {
    [$status, , $body] = $ask($path, $query, $token);

    if ($status !== 200 || ! is_array($body) || ! array_is_list($body)) {
        return [false, ["{$name}: GET {$path} answered {$status}, and not a list"]];
    }

    if ($body === [] || $recording($name)['body'] === []) {
        echo "::notice::{$name}: nothing at {$path}, so its shape was not compared.\n";

        return [false, []];
    }

    return [true, array_map(static fn (string $fault): string => "{$name}: {$fault}", $differences($recording($name)['body'][0], $body[0], 'record'))];
};

[$status, , $first] = $ask('/user/repos', ['sort' => 'pushed', 'direction' => 'desc', 'per_page' => '1'], $token);
$repository = $status === 200 && is_array($first) && isset($first[0]['full_name']) && is_string($first[0]['full_name']) ? $first[0]['full_name'] : null;

[$status, , $organisations] = $ask('/user/orgs', ['per_page' => '1'], $token);
$organisation = $status === 200 && is_array($organisations) && isset($organisations[0]['login']) && is_string($organisations[0]['login']) ? $organisations[0]['login'] : null;

$lists = [
    'user-orgs' => ['/user/orgs', []],
    ...($organisation === null ? [] : ['orgs-acme-repos' => ['/orgs/'.rawurlencode($organisation).'/repos', ['type' => 'all']]]),
    ...($repository === null ? [] : [
        'repo-issues-loom' => ["/repos/{$repository}/issues", ['state' => 'all']],
    ]),
];

foreach ($lists as $name => [$path, $query]) {
    [$was, $found] = $compareFirst($name, $path, [...$query, 'per_page' => '1']);
    $faults = [...$faults, ...$found];
    $compared += $was ? 1 : 0;
}

// One repository, the first the account sees: what the page of a repository reads.
if ($repository !== null) {
    [$status, , $body] = $ask("/repos/{$repository}", [], $token);
    $faults = $status === 200 && is_array($body)
        ? [...$faults, ...array_map(static fn (string $fault): string => "repos-acme-loom: {$fault}", $differences($recording('repos-acme-loom')['body'], $body, 'record'))]
        : [...$faults, "repos-acme-loom: GET /repos/{$repository} answered {$status}"];
    $compared++;
}

// The searches of the dashboard: their records are in "items". What the account finds may be nothing: then it is not compared.
[$status, , $me] = $ask('/user', [], $token);
$login = $status === 200 && is_array($me) && isset($me['login']) && is_string($me['login']) ? $me['login'] : null;

foreach ($login === null ? [] : [
    'search-commits' => ['/search/commits', ['q' => "author:{$login}"]],
    'search-issues-prs' => ['/search/issues', ['q' => "type:pr involves:{$login}"]],
] as $name => [$path, $query]) {
    [$status, , $body] = $ask($path, [...$query, 'per_page' => '1'], $token);
    $items = is_array($body) && isset($body['items']) && is_array($body['items']) ? $body['items'] : null;

    if ($status !== 200 || $items === null) {
        $faults[] = "{$name}: GET {$path} answered {$status}, and no \"items\"";

        continue;
    }

    if ($items === []) {
        echo "::notice::{$name}: nothing found at {$path}, so its shape was not compared.\n";

        continue;
    }

    $faults = [...$faults, ...array_map(static fn (string $fault): string => "{$name}: {$fault}", $differences($recording($name)['body']['items'][0], $items[0], 'record'))];
    $compared++;
}

if ($repository === null) {
    echo "::notice::the account sees no repository: the issues, the commits and the pull requests of one were not compared.\n";
}

if ($organisation === null) {
    echo "::notice::the account belongs to no organisation: the repositories of one were not compared.\n";
}

// Who the token belongs to.
[$status, , $body] = $ask('/user', [], $token);
$faults = $status === 200 && is_array($body)
    ? [...$faults, ...array_map(static fn (string $fault): string => "user: {$fault}", $differences($recording('user')['body'], $body, 'record'))]
    : [...$faults, "user: GET /user answered {$status}"];
$compared++;

// A token GitHub does not take: asked with one that is none, on purpose.
[$status, , $body] = $ask('/user/repos', [], 'not-a-token');
$faults = $status === 401 && is_array($body)
    ? [...$faults, ...array_map(static fn (string $fault): string => "error-unauthenticated: {$fault}", $differences($recording('error-unauthenticated')['body'], $body, 'body'))]
    : [...$faults, "error-unauthenticated: a call with no good token answered {$status}, and not 401"];
$compared++;

// Something that is not there.
[$status, , $body] = $ask('/repos/acme-shape-check/there-is-no-such-repository', [], $token);
$faults = $status === 404 && is_array($body)
    ? [...$faults, ...array_map(static fn (string $fault): string => "error-not-found: {$fault}", $differences($recording('error-not-found')['body'], $body, 'body'))]
    : [...$faults, "error-not-found: a repository that does not exist answered {$status}, and not 404"];
$compared++;

echo "Compared {$compared} recordings with the real API. Not compared: the limit of requests (it cannot be caused on purpose) and the exchange of a code (it needs a person).\n";

foreach ($faults as $fault) {
    echo "::error::{$fault}\n";
}

exit($faults === [] ? 0 : 1);
