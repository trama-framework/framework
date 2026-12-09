<?php

declare(strict_types=1);

/*
 * The last page: the header says the page before and the first, and no next.
 * Shape: https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/user/repos', ['per_page' => '2', 'page' => '3']],
    'status' => 200,
    'headers' => ['Link' => '<https://api.github.com/user/repos?per_page=2&page=2>; rel="prev", <https://api.github.com/user/repos?per_page=2&page=1>; rel="first"'],
    'body' => [$acme['weft']],
];
