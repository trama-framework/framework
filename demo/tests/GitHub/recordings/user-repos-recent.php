<?php

declare(strict_types=1);

/*
 * The repositories of the person pushed to last, the latest first: one page of six, of which the account has five.
 * Shape: https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/user/repos', ['sort' => 'pushed', 'direction' => 'desc', 'per_page' => '6']],
    'status' => 200,
    'headers' => [],
    'body' => [$acme['loom'], $acme['shuttle'], $acme['warp'], $acme['weft'], $acme['notes']],
];
