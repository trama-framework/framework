<?php

declare(strict_types=1);

/*
 * The latest commits of acme-ana/notes, the repository of the person.
 * Shape: https://docs.github.com/en/rest/commits/commits#list-commits
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/commits/commits#list-commits',
    'request' => ['GET', 'https://api.github.com/repos/acme-ana/notes/commits', ['per_page' => '10']],
    'status' => 200,
    'headers' => [],
    'body' => [
        $acme['commit']('e81a2f0', 'Write down the sizes of the looms', '2026-11-10T19:30:00Z', $acme['person']('acme-ana', 9001)),
    ],
];
