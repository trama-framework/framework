<?php

declare(strict_types=1);

/*
 * Says what changed in Filament since the inherited code was last read.
 *
 * The folder inherited/ mirrors the packages of Filament, so each file there
 * has the same path upstream. This compares the tag written in
 * inherited/reviewed-up-to with the newest tag of the same major version, and
 * prints the inherited files that changed between the two, and the security
 * advisories published since.
 *
 * It ends with an error when there is something to read. After reading, and
 * bringing what matters, the new tag is written to inherited/reviewed-up-to.
 *
 *   php bin/upstream.php
 */

const REPOSITORY = 'https://github.com/filamentphp/filament';
const ADVISORIES = 'https://api.github.com/repos/filamentphp/filament/security-advisories?per_page=100';
const PACKAGES = ['support', 'panels', 'forms', 'tables'];

/**
 * @return list<string>
 */
function git(string $directory, string $command): array
{
    exec('git -C '.escapeshellarg($directory).' '.$command.' 2>/dev/null', $lines, $status);

    if ($status !== 0) {
        fwrite(STDERR, "git {$command} failed.\n");
        exit(2);
    }

    return $lines;
}

$inherited = (string) realpath(__DIR__.'/../inherited');
$reviewed = trim((string) file_get_contents($inherited.'/reviewed-up-to'));
$major = (int) ltrim($reviewed, 'v');

// The history of Filament with no file contents: enough to compare two tags by name.
$clone = sys_get_temp_dir().'/filament-upstream';

if (! is_dir($clone)) {
    exec('git clone --quiet --bare --filter=blob:none '.REPOSITORY.' '.escapeshellarg($clone), $ignored, $status);

    if ($status !== 0) {
        fwrite(STDERR, "Filament could not be fetched.\n");
        exit(2);
    }
} else {
    git($clone, 'fetch --quiet --tags origin');
}

$tags = array_values(array_filter(
    git($clone, 'tag --list '.escapeshellarg("v{$major}.*")),
    static fn (string $tag): bool => preg_match('/^v\d+\.\d+\.\d+$/', $tag) === 1,
));

usort($tags, version_compare(...));

$latest = $tags === [] ? $reviewed : $tags[array_key_last($tags)];

$paths = implode(' ', array_map(static fn (string $package): string => "packages/{$package}", PACKAGES));
$changed = $latest === $reviewed ? [] : git($clone, "diff --name-only {$reviewed} {$latest} -- {$paths}");

$toRead = [];
$others = 0;

foreach ($changed as $path) {
    $local = $inherited.'/'.substr($path, strlen('packages/'));

    if (is_file($local)) {
        $toRead[] = $path;
    } else {
        $others++;
    }
}

$reviewedOn = git($clone, "log -1 --format=%cI {$reviewed}")[0];

$answer = @file_get_contents(ADVISORIES, context: stream_context_create(['http' => [
    'header' => "User-Agent: upstream-check\r\nAccept: application/vnd.github+json\r\n",
    'timeout' => 20,
]]));

$advisories = [];
$advisoriesWereRead = is_string($answer);

foreach ($advisoriesWereRead ? (array) json_decode($answer, true) : [] as $advisory) {
    if (is_array($advisory) && strtotime((string) ($advisory['published_at'] ?? '')) > strtotime($reviewedOn)) {
        $advisories[] = sprintf('%s  %s  %s', $advisory['severity'] ?? '?', $advisory['html_url'] ?? '', $advisory['summary'] ?? '');
    }
}

echo "Inherited code read up to {$reviewed}. Newest Filament {$major}: {$latest}.\n\n";

echo 'Inherited files that changed upstream: '.count($toRead)."\n";

foreach ($toRead as $path) {
    echo "  {$path}\n";
}

echo "\nSecurity advisories published since {$reviewed}: ".($advisoriesWereRead ? (string) count($advisories) : 'could not be read')."\n";

foreach ($advisories as $advisory) {
    echo "  {$advisory}\n";
}

echo "\nOther files changed in the same packages, not inherited: {$others}.\n";

if ($toRead !== [] || $advisories !== [] || ! $advisoriesWereRead) {
    echo "\nCompare: ".REPOSITORY."/compare/{$reviewed}...{$latest}\n";
    echo "After reading, write {$latest} to inherited/reviewed-up-to.\n";

    exit(1);
}

echo "\nNothing to read.\n";
