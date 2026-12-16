<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Trama\Data\Criteria;
use Trama\Data\CursorPagination;
use Trama\Data\Environment;
use Trama\Data\Pagination;
use Trama\Data\Session;
use Trama\Data\SortDirection;

/**
 * The data protocol of Trama, in code. An API that follows it needs no class
 * in the project: TRAMA_API_URL says where it is, and every source works.
 */
class TramaApiContract implements ApiContract
{
    public function __construct(protected Environment $environment) {}

    public function baseUrl(): string
    {
        return $this->environment->string('TRAMA_API_URL');
    }

    /** Every choice at its default: a call waits 10 seconds, a read is tried again once, a page has up to 100 records, and no name of a query is hidden. */
    public function config(ApiConfig $config): ApiConfig
    {
        return $config;
    }

    public function headers(Session $session): array
    {
        return ['Authorization' => "Bearer {$session->token}"];
    }

    /**
     * Each filter is a parameter with its own name, next to order_by,
     * order_dir, page and page_size. What has no value is left out.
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
            $query['order_by'] = $criteria->orderBy;
            $query['order_dir'] = $criteria->orderDir === SortDirection::Descending ? 'desc' : 'asc';
        }

        // A list paginated by cursor is asked for by its cursor, and has no page number.
        if ($criteria->cursor !== null) {
            $query['cursor'] = $criteria->cursor;
        } else {
            $query['page'] = $criteria->page;
        }

        if ($criteria->pageSize !== null) {
            $query['page_size'] = $criteria->pageSize;
        }

        return $query;
    }

    /**
     * {"items": [...], "_meta": {"pagination": {...}, "can": {...}}}
     * Each item has the format of a record.
     */
    public function readList(ApiResponse $response): ApiList
    {
        $body = $response->body;
        $meta = is_array($body['_meta'] ?? null) ? $body['_meta'] : [];

        return new ApiList(
            items: array_map($this->readItem(...), array_values(array_filter(is_array($body['items'] ?? null) ? $body['items'] : [], is_array(...)))),
            pagination: $this->readPagination($response),
            can: $this->permissions($meta['can'] ?? null),
        );
    }

    /**
     * The pagination of a list, or null when the list is not cut in pages. It
     * is in "_meta.pagination" of the body. An API that says it somewhere
     * else, such as a header, has this method written again.
     *
     * Numbered pages: {"total", "page", "page_size", "total_pages"}.
     * By cursor, when there is no "page": {"next_cursor", "previous_cursor", "page_size"}.
     */
    protected function readPagination(ApiResponse $response): Pagination|CursorPagination|null
    {
        $meta = is_array($response->body['_meta'] ?? null) ? $response->body['_meta'] : [];
        $pagination = $meta['pagination'] ?? null;

        if (! is_array($pagination)) {
            return null;
        }

        if (! array_key_exists('page', $pagination) && (array_key_exists('next_cursor', $pagination) || array_key_exists('previous_cursor', $pagination))) {
            return new CursorPagination(
                next: $this->cursor($pagination['next_cursor'] ?? null),
                previous: $this->cursor($pagination['previous_cursor'] ?? null),
                pageSize: isset($pagination['page_size']) ? $this->integer($pagination['page_size']) : null,
            );
        }

        return new Pagination(
            total: $this->integer($pagination['total'] ?? null),
            page: $this->integer($pagination['page'] ?? null),
            pageSize: $this->integer($pagination['page_size'] ?? null),
            totalPages: $this->integer($pagination['total_pages'] ?? null),
        );
    }

    private function cursor(mixed $value): ?string
    {
        return (is_string($value) && $value !== '') || is_int($value) ? (string) $value : null;
    }

    public function readRecord(ApiResponse $response): ApiRecord
    {
        return $this->readItem($response->body);
    }

    /**
     * One record, alone or as an item of a list: a flat object. "_meta" is the
     * only reserved key, and everything else is data.
     *
     * @param  array<array-key, mixed>  $body
     */
    protected function readItem(array $body): ApiRecord
    {
        $meta = is_array($body['_meta'] ?? null) ? $body['_meta'] : [];
        $version = $meta['version'] ?? null;

        unset($body['_meta']);

        return new ApiRecord(
            attributes: $body,
            version: is_string($version) || is_int($version) ? (string) $version : null,
            can: $this->permissions($meta['can'] ?? null),
        );
    }

    /** The values as they are: a flat object of JSON, a reference as its id. */
    public function writeBody(array $values): array
    {
        return $values;
    }

    /** If-Match with the version between quotes, when the record has one; nothing otherwise, and the last write wins. */
    public function writeHeaders(?string $version): array
    {
        return $version === null ? [] : ['If-Match' => '"'.$version.'"'];
    }

    /**
     * A problem of RFC 9457: {"detail": "...", "errors": {"email": ["..."]}}.
     * The message is "detail", and "title" when there is no "detail".
     */
    public function readError(ApiResponse $response): ApiError
    {
        $body = $response->body;
        $fields = [];

        foreach (is_array($body['errors'] ?? null) ? $body['errors'] : [] as $name => $messages) {
            $fields[(string) $name] = array_values(array_filter(is_array($messages) ? $messages : [$messages], is_string(...)));
        }

        return new ApiError(
            message: $this->text($body['detail'] ?? null) ?? $this->text($body['title'] ?? null) ?? '',
            fields: $fields,
        );
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * The "can" of an answer as a list of what is allowed. Only true allows.
     *
     * @return array<string, bool>
     */
    protected function permissions(mixed $can): array
    {
        $permissions = [];

        foreach (is_array($can) ? $can : [] as $operation => $allowed) {
            $permissions[(string) $operation] = $allowed === true;
        }

        return $permissions;
    }

    private function integer(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
