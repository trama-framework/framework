<?php

declare(strict_types=1);

/*
 * The organisations the person belongs to: one, Acme. GitHub answers them only to a token with the scope "read:org".
 * Shape: https://docs.github.com/en/rest/orgs/orgs#list-organizations-for-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/orgs/orgs#list-organizations-for-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/user/orgs', ['per_page' => '6']],
    'status' => 200,
    'headers' => [],
    'body' => [
        $acme['organisation']('acme', 7000, 'Looms, shuttles and thread.'),
    ],
];
