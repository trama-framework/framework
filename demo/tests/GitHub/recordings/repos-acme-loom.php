<?php

declare(strict_types=1);

/*
 * One repository, by its owner and its name: what the page of a repository reads.
 * Shape: https://docs.github.com/en/rest/repos/repos#get-a-repository
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/repos/repos#get-a-repository',
    'request' => ['GET', 'https://api.github.com/repos/acme/loom', []],
    'status' => 200,
    'headers' => [],
    'body' => [
        ...$acme['loom'],
        // One repository says more than a list does of it: what a list leaves out.
        'network_count' => 2,
        'subscribers_count' => 6,
        'organization' => $acme['person']('acme', 7000, 'Organization'),
    ],
];
