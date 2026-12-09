<?php

declare(strict_types=1);

/*
 * The issues of one repository, acme/loom: the same records as the list of the person, with no "repository" in each.
 * Shape: https://docs.github.com/en/rest/issues/issues#list-repository-issues
 */

$acme = require __DIR__.'/_acme.php';

return [
    'documented_at' => 'https://docs.github.com/en/rest/issues/issues#list-repository-issues',
    'request' => ['GET', 'https://api.github.com/repos/acme/loom/issues', ['state' => 'open', 'per_page' => '10']],
    'status' => 200,
    'headers' => [],
    'body' => array_map(static function (array $issue): array {
        unset($issue['repository']);

        return $issue;
    }, [
        $acme['issue'](5101, 12, 'The shuttle jams on a long thread', 'open', '2026-12-03T14:10:00Z', $acme['loom']),
        $acme['issue'](5102, 13, 'Free the shuttle before each pass', 'open', '2026-12-02T09:45:00Z', $acme['loom'], pullRequest: true),
    ]),
];
