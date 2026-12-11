<?php

declare(strict_types=1);

/*
 * The commits of acme-ana found across every repository, the latest first. Each item is a commit with its
 * repository, and a score of the search. The last one has an author GitHub knows no account for.
 * Shape: https://docs.github.com/en/rest/search/search#search-commits
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/search/search#search-commits',
    'request' => ['GET', 'https://api.github.com/search/commits', ['q' => 'author:acme-ana', 'sort' => 'author-date', 'order' => 'desc', 'per_page' => '10']],
    'status' => 200,
    'headers' => [],
    'body' => [
        'total_count' => 3,
        'incomplete_results' => false,
        'items' => [
            [...$acme['commit']('a1f3c9e', "Tighten the warp before weaving\n\nThe thread slipped on long runs.", '2026-12-04T09:12:00Z', $acme['person']('acme-ana', 9001)), 'repository' => $acme['loom'], 'score' => 1.0],
            [...$acme['commit']('d4e5f60', 'Write down the sizes of the looms', '2026-12-03T11:00:00Z', $acme['person']('acme-ana', 9001)), 'repository' => $acme['notes'], 'score' => 1.0],
            [...$acme['commit']('c09e5aa', 'Name the colours of the thread', '2026-12-01T11:05:00Z', null), 'repository' => $acme['loom'], 'score' => 1.0],
        ],
    ],
];
