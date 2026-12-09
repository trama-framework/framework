<?php

declare(strict_types=1);

/*
 * A token GitHub no longer takes: a 401. The documentation lists the status and gives no body for it: the body here, a message and where to read more, is how GitHub is known to answer, and is what the scheduled comparison checks.
 * Shape: https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/repos/repos#list-repositories-for-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/user/repos', []],
    'status' => 401,
    'headers' => [],
    'body' => ['message' => 'Bad credentials', 'documentation_url' => 'https://docs.github.com/rest', 'status' => '401'],
];
