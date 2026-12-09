<?php

declare(strict_types=1);

/*
 * The organisations of a person whose organisations have not granted access to the OAuth App: none are listed.
 * GitHub leaves out an organisation that restricts OAuth Apps and has not approved this one, which is so by default
 * for a new organisation: https://docs.github.com/en/organizations/managing-oauth-access-to-your-organizations-data/about-oauth-app-access-restrictions
 * Shape: https://docs.github.com/en/rest/orgs/orgs#list-organizations-for-the-authenticated-user
 */

return [
    'documented_at' => 'https://docs.github.com/en/rest/orgs/orgs#list-organizations-for-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/user/orgs', ['per_page' => '6']],
    'status' => 200,
    'headers' => [],
    'body' => [],
];
