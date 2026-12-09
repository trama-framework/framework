<?php

declare(strict_types=1);

/*
 * The first page of the repositories of the person: the header says the next page and the last, and no page before. The header is as https://docs.github.com/en/rest/using-the-rest-api/using-pagination-in-the-rest-api describes it.
 * Shape: https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/user/repos', ['per_page' => '2']],
    'status' => 200,
    'headers' => ['Link' => '<https://api.github.com/user/repos?per_page=2&page=2>; rel="next", <https://api.github.com/user/repos?per_page=2&page=3>; rel="last"'],
    'body' => [$acme['loom'], $acme['notes']],
];
