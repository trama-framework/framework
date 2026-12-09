<?php

declare(strict_types=1);

/*
 * A list that fits in one page, here the private repositories: there is no Link header at all.
 * Shape: https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/user/repos', ['visibility' => 'private']],
    'status' => 200,
    'headers' => [],
    'body' => [$acme['notes'], $acme['warp']],
];
