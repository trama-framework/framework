<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Trama\Data\Criteria;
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

    public function timeoutInSeconds(): int
    {
        return 10;
    }

    public function headers(Session $session): array
    {
        return ['token' => $session->token];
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

        $query['page'] = $criteria->page;

        if ($criteria->pageSize !== null) {
            $query['page_size'] = $criteria->pageSize;
        }

        return $query;
    }

    /**
     * {"items": [...], "_meta": {"pagination": {...}, "can": {...}}}
     * Each item has the format of a record.
     */
    public function readList(array $body): ApiList
    {
        $meta = is_array($body['_meta'] ?? null) ? $body['_meta'] : [];
        $pagination = is_array($meta['pagination'] ?? null) ? $meta['pagination'] : null;

        return new ApiList(
            items: array_map($this->readRecord(...), array_values(array_filter(is_array($body['items'] ?? null) ? $body['items'] : [], is_array(...)))),
            pagination: $pagination === null ? null : new Pagination(
                total: $this->integer($pagination['total'] ?? null),
                page: $this->integer($pagination['page'] ?? null),
                pageSize: $this->integer($pagination['page_size'] ?? null),
                totalPages: $this->integer($pagination['total_pages'] ?? null),
            ),
            can: $this->permissions($meta['can'] ?? null),
        );
    }

    /**
     * A flat object. "_meta" is the only reserved key: everything else is data.
     */
    public function readRecord(array $body): ApiRecord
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

    /**
     * {"error": "...", "fields": {"email": ["..."]}}
     */
    public function readError(int $status, array $body): ApiError
    {
        $fields = [];

        foreach (is_array($body['fields'] ?? null) ? $body['fields'] : [] as $name => $messages) {
            $fields[(string) $name] = array_values(array_filter(is_array($messages) ? $messages : [$messages], is_string(...)));
        }

        return new ApiError(
            message: is_string($body['error'] ?? null) ? $body['error'] : '',
            fields: $fields,
        );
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
