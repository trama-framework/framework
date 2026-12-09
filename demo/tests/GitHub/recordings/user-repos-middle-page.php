<?php

declare(strict_types=1);

/*
 * A page in the middle: the header says the page before, the next, the last and the first.
 * Shape: https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/user/repos', ['per_page' => '2', 'page' => '2']],
    'status' => 200,
    'headers' => ['Link' => '<https://api.github.com/user/repos?per_page=2&page=1>; rel="prev", <https://api.github.com/user/repos?per_page=2&page=3>; rel="next", <https://api.github.com/user/repos?per_page=2&page=3>; rel="last", <https://api.github.com/user/repos?per_page=2&page=1>; rel="first"'],
    'body' => [$acme['shuttle'], $acme['warp']],
];
