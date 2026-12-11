<?php

declare(strict_types=1);

/*
 * The last events of acme-ana, the latest first: pushes and other kinds, with acme/loom pushed to twice.
 * Shape: https://docs.github.com/en/rest/activity/events#list-events-for-the-authenticated-user
 */

$acme = require __DIR__.'/_acme.php';

$event = static fn (string $id, string $type, string $repository, string $at): array => [
    'id' => $id,
    'type' => $type,
    'actor' => $acme['person']('acme-ana', 9001),
    'repo' => ['id' => crc32($repository), 'name' => $repository, 'url' => "https://api.github.com/repos/{$repository}"],
    'payload' => [],
    'public' => true,
    'created_at' => $at,
];

return [
    'documented_at' => 'https://docs.github.com/en/rest/activity/events#list-events-for-the-authenticated-user',
    'request' => ['GET', 'https://api.github.com/users/acme-ana/events', ['per_page' => '100']],
    'status' => 200,
    'headers' => [],
    'body' => [
        $event('9001', 'PushEvent', 'acme/loom', '2026-12-04T09:12:00Z'),
        $event('9002', 'IssueCommentEvent', 'acme/warp', '2026-12-04T08:00:00Z'),
        $event('9003', 'PushEvent', 'acme-ana/notes', '2026-12-03T11:00:00Z'),
        $event('9004', 'PushEvent', 'acme/loom', '2026-12-02T10:00:00Z'),
        $event('9005', 'WatchEvent', 'acme/shuttle', '2026-12-01T12:00:00Z'),
    ],
];
