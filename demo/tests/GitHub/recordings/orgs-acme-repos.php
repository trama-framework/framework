<?php

declare(strict_types=1);

/*
 * The repositories of the organisation Acme. This list has "type" where the list of the person has "visibility".
 * Shape: https://docs.github.com/en/rest/repos/repos#list-organization-repositories
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/repos/repos#list-organization-repositories',
    'request' => ['GET', 'https://api.github.com/orgs/acme/repos', ['type' => 'all', 'per_page' => '25']],
    'status' => 200,
    'headers' => [],
    'body' => [$acme['loom'], $acme['shuttle'], $acme['warp'], $acme['weft']],
];
