<?php

declare(strict_types=1);

/*
 * The commits of acme-ana found in acme-ana/notes alone, the latest first.
 * Shape: https://docs.github.com/en/rest/search/search#search-commits
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/search/search#search-commits',
    'request' => ['GET', 'https://api.github.com/search/commits', ['q' => 'author:acme-ana repo:acme-ana/notes', 'sort' => 'author-date', 'order' => 'desc', 'per_page' => '10']],
    'status' => 200,
    'headers' => [],
    'body' => [
        'total_count' => 1,
        'incomplete_results' => false,
        'items' => [
            [...$acme['commit']('d4e5f60', 'Write down the sizes of the looms', '2026-12-03T11:00:00Z', $acme['person']('acme-ana', 9001)), 'repository' => $acme['notes'], 'score' => 1.0],
        ],
    ],
];
