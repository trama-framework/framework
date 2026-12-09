<?php

declare(strict_types=1);

/*
 * The limit of requests of the account ran out: a 403 whose headers say that none is left and when the count starts again, in seconds since 1970.
 * Shape: https://docs.github.com/en/rest/using-the-rest-api/rate-limits-for-the-rest-api#exceeding-the-rate-limit
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/using-the-rest-api/rate-limits-for-the-rest-api#exceeding-the-rate-limit',
    'request' => ['GET', 'https://api.github.com/user/repos', []],
    'status' => 403,
    'headers' => ['x-ratelimit-limit' => '5000', 'x-ratelimit-remaining' => '0', 'x-ratelimit-used' => '5000', 'x-ratelimit-reset' => '1796126400', 'x-ratelimit-resource' => 'core'],
    'body' => ['message' => 'API rate limit exceeded for user ID 9001.', 'documentation_url' => 'https://docs.github.com/rest/overview/rate-limits-for-the-rest-api', 'status' => '403'],
];
