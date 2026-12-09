<?php

declare(strict_types=1);

/*
 * The invented account, organisation and repositories every recording is
 * made of, so that each file says only what differs. None of it exists.
 */

$person = static fn (string $login, int $id, string $type = 'User'): array => [
    'login' => $login,
    'id' => $id,
    'node_id' => 'U_'.$id,
    'avatar_url' => "https://avatars.example.com/u/{$id}",
    'gravatar_id' => '',
    'url' => "https://api.github.com/users/{$login}",
    'html_url' => "https://github.com/{$login}",
    'type' => $type,
    'site_admin' => false,
];

$repository = static fn (int $id, string $owner, string $name, bool $private, ?string $language, ?string $pushedAt, array $permissions) => [
    'id' => $id,
    'node_id' => 'R_'.$id,
    'name' => $name,
    'full_name' => "{$owner}/{$name}",
    'owner' => $person($owner, $owner === 'acme' ? 7000 : 9001, $owner === 'acme' ? 'Organization' : 'User'),
    'private' => $private,
    'html_url' => "https://github.com/{$owner}/{$name}",
    'description' => "The {$name} of Acme.",
    'fork' => false,
    'url' => "https://api.github.com/repos/{$owner}/{$name}",
    'homepage' => null,
    'language' => $language,
    'forks_count' => 2,
    'stargazers_count' => 14,
    'watchers_count' => 14,
    'size' => 512,
    'default_branch' => 'main',
    'open_issues_count' => 3,
    'topics' => ['weaving'],
    'has_issues' => true,
    'archived' => false,
    'disabled' => false,
    'visibility' => $private ? 'private' : 'public',
    'pushed_at' => $pushedAt,
    'created_at' => '2026-01-12T09:00:00Z',
    'updated_at' => '2026-11-30T16:20:00Z',
    'permissions' => $permissions,
];

$issue = static fn (int $id, int $number, string $title, string $state, string $updatedAt, array $inRepository, bool $pullRequest = false) => [
    'id' => $id,
    'node_id' => 'I_'.$id,
    'url' => "https://api.github.com/repos/{$inRepository['full_name']}/issues/{$number}",
    'repository_url' => $inRepository['url'],
    'html_url' => "{$inRepository['html_url']}/".($pullRequest ? 'pull' : 'issues')."/{$number}",
    'number' => $number,
    'state' => $state,
    'state_reason' => $state === 'closed' ? 'completed' : null,
    'title' => $title,
    'body' => 'Written by somebody of Acme.',
    'user' => $person('acme-ana', 9001),
    'labels' => [],
    'assignees' => [$person('acme-ana', 9001)],
    'milestone' => null,
    'locked' => false,
    'comments' => 2,
    'closed_at' => $state === 'closed' ? $updatedAt : null,
    'created_at' => '2026-11-02T08:30:00Z',
    'updated_at' => $updatedAt,
    'author_association' => 'MEMBER',
    'repository' => $inRepository,
    ...($pullRequest ? ['pull_request' => [
        'url' => "https://api.github.com/repos/{$inRepository['full_name']}/pulls/{$number}",
        'html_url' => "{$inRepository['html_url']}/pull/{$number}",
        'diff_url' => "{$inRepository['html_url']}/pull/{$number}.diff",
        'patch_url' => "{$inRepository['html_url']}/pull/{$number}.patch",
        'merged_at' => null,
    ], 'draft' => false] : []),
];

$organisation = static fn (string $login, int $id, ?string $description) => [
    'login' => $login,
    'id' => $id,
    'node_id' => 'O_'.$id,
    'url' => "https://api.github.com/orgs/{$login}",
    'avatar_url' => "https://avatars.example.com/u/{$id}",
    'description' => $description,
];

$commit = static fn (string $sha, string $message, string $date, ?array $author) => [
    'sha' => $sha,
    'node_id' => 'C_'.$sha,
    'url' => "https://api.github.com/repos/acme/loom/commits/{$sha}",
    'html_url' => "https://github.com/acme/loom/commit/{$sha}",
    'commit' => [
        'author' => ['name' => $author === null ? 'Someone of Acme' : 'Ana of Acme', 'email' => 'someone@acme.example', 'date' => $date],
        'committer' => ['name' => 'Ana of Acme', 'email' => 'ana@acme.example', 'date' => $date],
        'message' => $message,
        'comment_count' => 0,
    ],
    // GitHub knows no account for an address nobody claimed: then the author is null.
    'author' => $author,
    'committer' => $author,
    'parents' => [],
];

$pull = static fn (int $id, int $number, string $title, string $state, bool $draft, string $updatedAt, array $inRepository) => [
    'id' => $id,
    'node_id' => 'PR_'.$id,
    'url' => "https://api.github.com/repos/{$inRepository['full_name']}/pulls/{$number}",
    'html_url' => "{$inRepository['html_url']}/pull/{$number}",
    'number' => $number,
    'state' => $state,
    'locked' => false,
    'title' => $title,
    'user' => $person('acme-ana', 9001),
    'body' => 'Written by somebody of Acme.',
    'labels' => [],
    'draft' => $draft,
    'created_at' => '2026-11-20T10:00:00Z',
    'updated_at' => $updatedAt,
    'closed_at' => $state === 'closed' ? $updatedAt : null,
    'merged_at' => null,
    'author_association' => 'MEMBER',
];

$all = ['admin' => true, 'maintain' => true, 'push' => true, 'triage' => true, 'pull' => true];
$write = ['admin' => false, 'maintain' => false, 'push' => true, 'triage' => true, 'pull' => true];
$read = ['admin' => false, 'maintain' => false, 'push' => false, 'triage' => false, 'pull' => true];

return [
    'person' => $person,
    'issue' => $issue,
    'organisation' => $organisation,
    'commit' => $commit,
    'pull' => $pull,
    'loom' => $repository(4101, 'acme', 'loom', false, 'PHP', '2026-12-01T10:22:00Z', $write),
    'notes' => $repository(4102, 'acme-ana', 'notes', true, null, null, $all),
    'shuttle' => $repository(4103, 'acme', 'shuttle', false, 'TypeScript', '2026-11-18T07:05:00Z', $read),
    'warp' => $repository(4104, 'acme', 'warp', true, 'Go', '2026-10-03T21:40:00Z', $write),
    'weft' => $repository(4105, 'acme', 'weft', false, 'PHP', '2026-09-14T12:00:00Z', $read),
];
