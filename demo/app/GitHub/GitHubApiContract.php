<?php

declare(strict_types=1);

namespace App\GitHub;

use DateTimeImmutable;
use DateTimeZone;
use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\ApiError;
use Trama\Data\Api\ApiList;
use Trama\Data\Api\ApiRecord;
use Trama\Data\Api\ApiResponse;
use Trama\Data\Api\TramaApiContract;
use Trama\Data\Criteria;
use Trama\Data\CursorPagination;
use Trama\Data\Session;
use Trama\Data\SortDirection;

/**
 * The REST API of GitHub, as it is: an API that was not written for Trama,
 * and that this application cannot change.
 *
 * What differs from the protocol of Trama is written here and nowhere else:
 * the headers GitHub asks for, the names it gives to a page, a sort and a
 * direction, a list that is a bare array with its next page in a header, and
 * an error that is a message.
 */
class GitHubApiContract extends TramaApiContract
{
    /** The version of the API this contract was written against. GitHub answers this version while the header says it. */
    private const string API_VERSION = '2026-03-10';

    public function baseUrl(): string
    {
        return 'https://api.github.com';
    }

    /**
     * A list asked with no size, such as the options of a select, asks for
     * 100 records, the most GitHub answers in a page; with no size GitHub
     * would answer 30. Nothing secret goes in a query here, so no key of it
     * is hidden: the token travels in a header, and a filter is a word of a
     * fixed list.
     */
    public function config(ApiConfig $config): ApiConfig
    {
        $config->request->timeout(10);
        $config->request->pageSize(100);

        return $config;
    }

    public function headers(Session $session): array
    {
        return [
            'Authorization' => "Bearer {$session->token}",
            'Accept' => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => self::API_VERSION,
        ];
    }

    /**
     * Each filter under its own name, then "sort" and "direction", then
     * "per_page" and "page". GitHub numbers its pages and counts nothing, so
     * the page to read arrives as a cursor: the number the answer before
     * gave, sent back as it came.
     */
    public function listQuery(Criteria $criteria): array
    {
        $query = [];

        foreach ($criteria->filters as $name => $value) {
            if ($value !== null) {
                $query[$name] = is_bool($value) ? ($value ? 'true' : 'false') : $value;
            }
        }

        if ($criteria->orderBy !== null) {
            $query['sort'] = $criteria->orderBy;
            $query['direction'] = $criteria->orderDir === SortDirection::Descending ? 'desc' : 'asc';
        }

        if ($criteria->pageSize !== null) {
            $query['per_page'] = $criteria->pageSize;
        }

        // The first page is asked with no number, as the first page of any list.
        if ($criteria->cursor !== null) {
            $query['page'] = $criteria->cursor;
        }

        return $query;
    }


    /**
     * A list is a bare array of records. What the person may do with the
     * list itself is said nowhere.
     */
    public function readList(ApiResponse $response): ApiList
    {
        return new ApiList(
            items: array_map($this->readItem(...), array_values(array_filter($response->body, is_array(...)))),
            pagination: $this->readPagination($response),
        );
    }

    /**
     * The pages of a list are in the "Link" header: the address of the next
     * one and of the one before, each marked with its "rel". The number of
     * the page in each address is the cursor. A list that fits in one page
     * has no such header, and is not cut in pages.
     */
    protected function readPagination(ApiResponse $response): ?CursorPagination
    {
        $link = $response->header('Link');

        if ($link === null || $link === '') {
            return null;
        }

        $pages = [];

        foreach (explode(',', $link) as $part) {
            if (preg_match('/<([^>]+)>\s*;\s*rel="([a-z]+)"/', $part, $found) === 1) {
                parse_str((string) parse_url($found[1], PHP_URL_QUERY), $query);

                $page = $query['page'] ?? null;

                if (is_string($page) && preg_match('/^[1-9][0-9]*$/', $page) === 1) {
                    $pages[$found[2]] = $page;
                }
            }
        }

        return new CursorPagination(next: $pages['next'] ?? null, previous: $pages['prev'] ?? null);
    }

    /**
     * A record is a flat object. It has no version. What the person may do
     * with it is in "permissions", when the record has it, written as GitHub
     * writes it: "admin", "push", "pull", and sometimes "maintain" and "triage".
     */
    protected function readItem(array $body): ApiRecord
    {
        return new ApiRecord(attributes: $body, can: $this->permissions($body['permissions'] ?? null));
    }

    /**
     * An error is {"message": "..."}. When the limit of requests of the
     * account ran out, the answer is a 403 or a 429 whose headers say so and
     * say when it starts again: that is told in plain words.
     */
    public function readError(ApiResponse $response): ApiError
    {
        if (in_array($response->status, [403, 429], true) && $response->header('x-ratelimit-remaining') === '0') {
            $reset = $response->header('x-ratelimit-reset');

            return new ApiError(is_numeric($reset)
                ? 'GitHub answers no more requests of this account until '.new DateTimeImmutable('@'.(int) $reset)->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('H:i').'. Its limit of requests for this hour ran out.'
                : 'GitHub answers no more requests of this account for now. Its limit of requests ran out.');
        }

        $message = $response->body['message'] ?? null;

        return new ApiError(is_string($message) ? $message : '');
    }
}
