<?php

declare(strict_types=1);

namespace App\GitHub;

use Trama\Data\Api\ApiList;
use Trama\Data\Api\ApiResponse;
use Trama\Data\Criteria;
use Trama\Data\SortDirection;

/**
 * The search API of GitHub: GET /search/commits, GET /search/issues. It
 * speaks as the rest of GitHub, with the token in a header and the pages in
 * the "Link" header, and differs in two things.
 *
 * What a list asks for is one query, "q": each filter is a qualifier,
 * "name:value", and the filter "q" holds the free words; they are joined by
 * spaces. The order is "sort" and "order". The records are in "items".
 *
 * GitHub answers 30 searches a minute. Past that it answers 403 or 422 with a
 * message, which is shown as any error of the API.
 */
final class GitHubSearchApiContract extends GitHubApiContract
{
    /**
     * "q", then "sort" and "order", then the page: per_page, and the page the
     * answer before gave, as for any list of GitHub. A value with a space is
     * quoted; a blank filter is left out.
     */
    public function listQuery(Criteria $criteria): array
    {
        $words = [];

        foreach ($criteria->filters as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $text = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;

            $words[] = $name === 'q' ? $text : $name.':'.(str_contains($text, ' ') ? '"'.str_replace('"', '', $text).'"' : $text);
        }

        $query = ['q' => implode(' ', $words)];

        if ($criteria->orderBy !== null) {
            $query['sort'] = $criteria->orderBy;
            $query['order'] = $criteria->orderDir === SortDirection::Descending ? 'desc' : 'asc';
        }

        // The page, as any list of GitHub asks for it.
        $paging = parent::listQuery(new Criteria(pageSize: $criteria->pageSize, cursor: $criteria->cursor));

        return [...$query, ...$paging];
    }

    /** A search answers {"total_count": ..., "items": [...]}: the records are the items. */
    public function readList(ApiResponse $response): ApiList
    {
        $items = $response->body['items'] ?? [];

        return new ApiList(
            items: array_map($this->readItem(...), array_values(array_filter(is_array($items) ? $items : [], is_array(...)))),
            pagination: $this->readPagination($response),
        );
    }
}
