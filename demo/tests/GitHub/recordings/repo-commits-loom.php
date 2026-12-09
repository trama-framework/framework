<?php

declare(strict_types=1);

/*
 * The latest commits of acme/loom, on its default branch. The last one has an author GitHub knows no account for.
 * Shape: https://docs.github.com/en/rest/commits/commits#list-commits
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/commits/commits#list-commits',
    'request' => ['GET', 'https://api.github.com/repos/acme/loom/commits', ['per_page' => '10']],
    'status' => 200,
    'headers' => [],
    'body' => [
        $acme['commit']('a1f3c9e', "Tighten the warp before weaving\n\nThe thread slipped on long runs.", '2026-12-04T09:12:00Z', $acme['person']('acme-ana', 9001)),
        $acme['commit']('b27d401', 'Count the passes of the shuttle', '2026-12-03T16:40:00Z', $acme['person']('acme-rui', 9002)),
        $acme['commit']('c09e5aa', 'Name the colours of the thread', '2026-12-01T11:05:00Z', null),
    ],
];
