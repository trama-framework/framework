<?php

declare(strict_types=1);

/*
 * The closed issues the person created: one, in one page.
 * Shape: https://docs.github.com/en/rest/issues/issues#list-issues-assigned-to-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/issues/issues#list-issues-assigned-to-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/issues', ['filter' => 'created', 'state' => 'closed']],
    'status' => 200,
    'headers' => [],
    'body' => [
        $acme['issue'](5090, 9, 'The loom squeaks', 'closed', '2026-11-20T11:00:00Z', $acme['loom']),
    ],
];
