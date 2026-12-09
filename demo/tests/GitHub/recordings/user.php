<?php

declare(strict_types=1);

/*
 * Who a token belongs to. This person shows a name and no email.
 * Shape: https://docs.github.com/en/rest/users/users#get-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/users/users#get-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/user', []],
    'status' => 200,
    'headers' => [],
    'body' => [
        ...$acme['person']('acme-ana', 9001),
        // A person may have no public name and no public email: both may be null.
        'name' => 'Ana of Acme',
        'company' => 'Acme',
        'blog' => null,
        'location' => null,
        'email' => null,
        'hireable' => null,
        'bio' => null,
        'public_repos' => 3,
        'public_gists' => 0,
        'followers' => 5,
        'following' => 4,
        'created_at' => '2025-03-01T10:00:00Z',
        'updated_at' => '2026-11-30T16:20:00Z',
    ],
];
