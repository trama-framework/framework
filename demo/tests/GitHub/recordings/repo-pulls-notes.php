<?php

declare(strict_types=1);

/*
 * The pull requests of acme-ana/notes: none.
 * Shape: https://docs.github.com/en/rest/pulls/pulls#list-pull-requests
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/pulls/pulls#list-pull-requests',
    'request' => ['GET', 'https://api.github.com/repos/acme-ana/notes/pulls', ['state' => 'all', 'sort' => 'updated', 'direction' => 'desc', 'per_page' => '6']],
    'status' => 200,
    'headers' => [],
    'body' => [],
];
