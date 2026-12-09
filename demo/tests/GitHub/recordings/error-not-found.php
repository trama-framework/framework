<?php

declare(strict_types=1);

/*
 * What GitHub answers for something that is not there, or that the token may not see.
 * Shape: https://docs.github.com/en/rest/issues/issues#list-issues-assigned-to-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/issues/issues#list-issues-assigned-to-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/issues', []],
    'status' => 404,
    'headers' => [],
    'body' => ['message' => 'Not Found', 'documentation_url' => 'https://docs.github.com/rest', 'status' => '404'],
];
