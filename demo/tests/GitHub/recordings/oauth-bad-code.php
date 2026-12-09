<?php

declare(strict_types=1);

/*
 * The exchange of a code that is wrong or too old. The documentation gives this body and no status: it is recorded as a 200 with an error in it, which is what this application has to stand.
 * Shape: https://docs.github.com/en/apps/oauth-apps/maintaining-oauth-apps/troubleshooting-oauth-app-access-token-request-errors#bad-verification-code
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/apps/oauth-apps/maintaining-oauth-apps/troubleshooting-oauth-app-access-token-request-errors#bad-verification-code',
    'request' => ['POST', 'https://github.com/login/oauth/access_token', []],
    'status' => 200,
    'headers' => [],
    'body' => [
        'error' => 'bad_verification_code',
        'error_description' => 'The code passed is incorrect or expired.',
        'error_uri' => '/apps/managing-oauth-apps/troubleshooting-oauth-app-access-token-request-errors/#bad-verification-code',
    ],
];
