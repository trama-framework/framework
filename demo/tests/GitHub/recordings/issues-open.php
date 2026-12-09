<?php

declare(strict_types=1);

/*
 * The open issues the person sees, across repositories. One of the three is a pull request.
 * Shape: https://docs.github.com/en/rest/issues/issues#list-issues-assigned-to-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/issues/issues#list-issues-assigned-to-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/issues', ['filter' => 'all', 'state' => 'open']],
    'status' => 200,
    'headers' => ['Link' => '<https://api.github.com/issues?filter=all&state=open&per_page=30&page=2>; rel="next", <https://api.github.com/issues?filter=all&state=open&per_page=30&page=2>; rel="last"'],
    'body' => [
        $acme['issue'](5101, 12, 'The shuttle jams on a long thread', 'open', '2026-12-03T14:10:00Z', $acme['loom']),
        // A pull request: for this list it is an issue with one more key.
        $acme['issue'](5102, 13, 'Free the shuttle before each pass', 'open', '2026-12-02T09:45:00Z', $acme['loom'], pullRequest: true),
        $acme['issue'](5103, 4, 'Document the warp tension', 'open', '2026-11-27T17:30:00Z', $acme['warp']),
    ],
];
