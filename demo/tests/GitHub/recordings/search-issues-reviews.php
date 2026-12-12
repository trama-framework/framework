<?php

declare(strict_types=1);

/*
 * The open pull requests whose review is asked of acme-ana, counted: one item a page, and the count of all of them.
 * Shape: https://docs.github.com/en/rest/search/search#search-issues-and-pull-requests
 */

$acme = require __DIR__.'/_acme.php';

$found = static function (array $issue): array {
    unset($issue['repository']);

    return [...$issue, 'score' => 1.0];
};

return [
    'documented_at' => 'https://docs.github.com/en/rest/search/search#search-issues-and-pull-requests',
    'request' => ['GET', 'https://api.github.com/search/issues', ['q' => 'type:pr is:open review-requested:acme-ana', 'per_page' => '1']],
    'status' => 200,
    'headers' => [],
    'body' => [
        'total_count' => 2,
        'incomplete_results' => false,
        'items' => [
            $found($acme['issue'](5301, 15, 'Count the threads of each pass', 'open', '2026-12-03T10:00:00Z', $acme['loom'], pullRequest: true)),
        ],
    ],
];
