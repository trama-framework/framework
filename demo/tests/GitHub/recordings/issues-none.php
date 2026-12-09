<?php

declare(strict_types=1);

/*
 * No issue matches: an empty array, and no Link header.
 * Shape: https://docs.github.com/en/rest/issues/issues#list-issues-assigned-to-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/issues/issues#list-issues-assigned-to-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/issues', ['filter' => 'mentioned', 'state' => 'open']],
    'status' => 200,
    'headers' => [],
    'body' => [],
];
