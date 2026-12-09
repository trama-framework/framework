<?php

declare(strict_types=1);

/*
 * The repositories the person owns, and no one else: "affiliation=owner".
 * Shape: https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/user/repos', ['affiliation' => 'owner', 'per_page' => '25']],
    'status' => 200,
    'headers' => [],
    'body' => [$acme['notes']],
];
