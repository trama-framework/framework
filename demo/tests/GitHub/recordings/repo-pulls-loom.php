<?php

declare(strict_types=1);

/*
 * The pull requests of acme/loom, open or not, the ones updated last first.
 * Shape: https://docs.github.com/en/rest/pulls/pulls#list-pull-requests
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/pulls/pulls#list-pull-requests',
    'request' => ['GET', 'https://api.github.com/repos/acme/loom/pulls', ['state' => 'all', 'sort' => 'updated', 'direction' => 'desc', 'per_page' => '6']],
    'status' => 200,
    'headers' => [],
    'body' => [
        $acme['pull'](6101, 13, 'Free the shuttle before each pass', 'open', false, '2026-12-02T09:45:00Z', $acme['loom']),
        $acme['pull'](6102, 11, 'Try a wider warp', 'open', true, '2026-11-29T15:00:00Z', $acme['loom']),
        $acme['pull'](6103, 9, 'Name the colours of the thread', 'closed', false, '2026-11-25T08:20:00Z', $acme['loom']),
    ],
];
