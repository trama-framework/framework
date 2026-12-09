<?php

declare(strict_types=1);

/*
 * The exchange of a code for a token, asked with Accept: application/json. The token is invented and opens nothing.
 * Shape: https://docs.github.com/en/apps/oauth-apps/building-oauth-apps/authorizing-oauth-apps#2-users-are-redirected-back-to-your-site-by-github
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/apps/oauth-apps/building-oauth-apps/authorizing-oauth-apps#2-users-are-redirected-back-to-your-site-by-github',
    'request' => ['POST', 'https://github.com/login/oauth/access_token', []],
    'status' => 200,
    'headers' => [],
    'body' => ['access_token' => 'recorded-token-of-acme-ana', 'scope' => 'repo,read:org', 'token_type' => 'bearer'],
];
