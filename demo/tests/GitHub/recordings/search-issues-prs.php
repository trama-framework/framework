<?php

declare(strict_types=1);

/*
 * The pull requests acme-ana opened, found across every repository, the ones updated last first. An item is an
 * issue with "pull_request", and says its repository only by its address.
 * Shape: https://docs.github.com/en/rest/search/search#search-issues-and-pull-requests
 */

$acme = require __DIR__.'/_acme.php';

$found = static function (array $issue): array {
    unset($issue['repository']);

    return [...$issue, 'score' => 1.0];
};

return [
    'documented_at' => 'https://docs.github.com/en/rest/search/search#search-issues-and-pull-requests',
    'request' => ['GET', 'https://api.github.com/search/issues', ['q' => 'type:pr is:open author:acme-ana', 'sort' => 'updated', 'order' => 'desc', 'per_page' => '10']],
    'status' => 200,
    'headers' => [],
    'body' => [
        'total_count' => 2,
        'incomplete_results' => false,
        'items' => [
            $found($acme['issue'](5102, 13, 'Free the shuttle before each pass', 'open', '2026-12-02T09:45:00Z', $acme['loom'], pullRequest: true)),
            $found($acme['issue'](5201, 4, 'Keep the notes of each loom', 'open', '2026-11-30T16:20:00Z', $acme['notes'], pullRequest: true)),
        ],
    ],
];
