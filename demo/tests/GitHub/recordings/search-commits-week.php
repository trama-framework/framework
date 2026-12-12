<?php

declare(strict_types=1);

/*
 * The commits acme-ana wrote in the seven days before 2026-12-11, counted: one item a page, and the count of all of them.
 * Shape: https://docs.github.com/en/rest/search/search#search-commits
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/search/search#search-commits',
    'request' => ['GET', 'https://api.github.com/search/commits', ['q' => 'author:acme-ana author-date:>2026-12-04', 'per_page' => '1']],
    'status' => 200,
    'headers' => [],
    'body' => [
        'total_count' => 17,
        'incomplete_results' => false,
        'items' => [
            [...$acme['commit']('a1f3c9e', 'Tighten the warp before weaving', '2026-12-04T09:12:00Z', $acme['person']('acme-ana', 9001)), 'repository' => $acme['loom'], 'score' => 1.0],
        ],
    ],
];
