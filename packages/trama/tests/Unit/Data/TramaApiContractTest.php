<?php

declare(strict_types=1);

use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\ApiResponse;
use Trama\Data\Api\TramaApiContract;
use Trama\Data\Criteria;
use Trama\Data\CursorPagination;
use Trama\Data\Environment;
use Trama\Data\Pagination;
use Trama\Data\Session;
use Trama\Data\SortDirection;
use Trama\Data\User;

function contract(): TramaApiContract
{
    return new TramaApiContract(new Environment);
}

/**
 * @param  array<array-key, mixed>  $body
 * @param  array<string, string>  $headers
 */
function answered(array $body, int $status = 200, array $headers = []): ApiResponse
{
    return new ApiResponse($status, $body, $headers);
}

it('sends the token of the session as a bearer token', function (): void {
    $session = new Session('abc', new DateTimeImmutable, new User('1', 'Ana', 'ana@example.com'), []);

    expect(contract()->headers($session))->toBe(['Authorization' => 'Bearer abc'])
        ->and(contract()->config(new ApiConfig)->request->resolvedTimeout())->toBe(10);
});

it('writes a list request with each filter under its own name', function (): void {
    $query = contract()->listQuery(new Criteria(
        filters: ['name' => 'mar', 'blocked' => false, 'group' => null, 'vip' => true],
        orderBy: 'name',
        orderDir: SortDirection::Descending,
        page: 2,
        pageSize: 25,
    ));

    expect($query)->toBe([
        'name' => 'mar',
        'blocked' => 'false',
        'vip' => 'true',
        'order_by' => 'name',
        'order_dir' => 'desc',
        'page' => 2,
        'page_size' => 25,
    ]);
});

it('leaves the order and the size of the page to the API when they are not asked for', function (): void {
    expect(contract()->listQuery(new Criteria))->toBe(['page' => 1]);
});

it('reads a list with pages', function (): void {
    $list = contract()->readList(answered([
        'items' => [['id' => '15', 'name' => 'Maria Souza'], ['id' => '22', 'name' => 'Marcos Lima', '_meta' => ['version' => '2']]],
        '_meta' => [
            'pagination' => ['total' => 1340, 'page' => 2, 'page_size' => 25, 'total_pages' => 54],
            'can' => ['create' => true],
        ],
    ]));

    expect($list->items)->toHaveCount(2)
        ->and($list->items[1]->attributes)->toBe(['id' => '22', 'name' => 'Marcos Lima'])
        ->and($list->items[1]->version)->toBe('2')
        ->and($list->pagination)->toEqual(new Pagination(total: 1340, page: 2, pageSize: 25, totalPages: 54))
        ->and($list->can)->toBe(['create' => true]);
});

it('reads a list without pages as one without pagination', function (): void {
    $list = contract()->readList(answered(['items' => [['id' => '1', 'label' => 'Retail']]]));

    expect($list->pagination)->toBeNull()->and($list->can)->toBe([]);
});

it('reads a record apart from what the API says about it', function (): void {
    $record = contract()->readRecord(answered([
        'id' => '15',
        'name' => 'Maria Souza',
        'billing_address' => ['zip_code' => '1310-100'],
        '_meta' => ['version' => '7', 'can' => ['update' => true, 'delete' => false]],
    ]));

    expect($record->attributes)->toBe(['id' => '15', 'name' => 'Maria Souza', 'billing_address' => ['zip_code' => '1310-100']])
        ->and($record->version)->toBe('7')
        ->and($record->can)->toBe(['update' => true, 'delete' => false]);
});

it('reads a record that has no meta', function (): void {
    $record = contract()->readRecord(answered(['id' => '1', 'product' => 'Thread']));

    expect($record->version)->toBeNull()->and($record->can)->toBe([]);
});

it('reads an error with the messages of each field', function (): void {
    $error = contract()->readError(answered([
        'type' => 'about:blank',
        'title' => 'Unprocessable Content',
        'status' => 422,
        'detail' => 'The submitted data is invalid.',
        'errors' => ['email' => ['Enter a valid email address.'], 'billing_address.zip_code' => ['Zip code not found.']],
    ], 422));

    expect($error->message)->toBe('The submitted data is invalid.')
        ->and($error->fields)->toBe([
            'email' => ['Enter a valid email address.'],
            'billing_address.zip_code' => ['Zip code not found.'],
        ]);
});

it('reads an error that has no body as one without a message', function (): void {
    $error = contract()->readError(answered([], 500));

    expect($error->message)->toBe('')->and($error->fields)->toBe([]);
});

it('reads the title as the message when a problem has no detail', function (): void {
    expect(contract()->readError(answered(['title' => 'Not allowed'], 403))->message)->toBe('Not allowed')
        ->and(contract()->readError(answered(['title' => 'Not allowed', 'detail' => ''], 403))->message)->toBe('Not allowed')
        ->and(contract()->readError(answered([], 500))->message)->toBe('');
});

it('asks for a page by its cursor, without a page number', function (): void {
    expect(contract()->listQuery(new Criteria(cursor: 'abc', pageSize: 20)))->toBe(['cursor' => 'abc', 'page_size' => 20])
        ->and(contract()->listQuery(new Criteria))->toBe(['page' => 1]);
});

it('reads a list paginated by cursor', function (): void {
    $list = contract()->readList(answered([
        'items' => [],
        '_meta' => ['pagination' => ['next_cursor' => 'abc', 'previous_cursor' => null, 'page_size' => 20]],
    ]));

    expect($list->pagination)->toBeInstanceOf(CursorPagination::class)
        ->and($list->pagination)->toEqual(new CursorPagination(next: 'abc', previous: null, pageSize: 20));
});

it('reads the last page of a list paginated by cursor', function (): void {
    $list = contract()->readList(answered(['items' => [], '_meta' => ['pagination' => ['next_cursor' => null]]]));

    expect($list->pagination)->toEqual(new CursorPagination(next: null));
});

it('reads numbered pages when the pagination has a page', function (): void {
    $list = contract()->readList(answered([
        'items' => [],
        '_meta' => ['pagination' => ['total' => 64, 'page' => 2, 'page_size' => 20, 'total_pages' => 4, 'next_cursor' => 'ignored']],
    ]));

    expect($list->pagination)->toEqual(new Pagination(total: 64, page: 2, pageSize: 20, totalPages: 4));
});

it('finds a header whatever the case it is asked in', function (): void {
    $response = answered([], headers: ['Retry-After' => '2']);

    expect($response->header('retry-after'))->toBe('2')
        ->and($response->header('RETRY-AFTER'))->toBe('2')
        ->and($response->header('Link'))->toBeNull();
});

it('lets a contract read the pagination from a header', function (): void {
    $contract = new class(new Environment) extends TramaApiContract
    {
        protected function readPagination(ApiResponse $response): CursorPagination
        {
            preg_match('/<[^>]*[?&]page=(\d+)[^>]*>; rel="next"/', (string) $response->header('Link'), $next);

            return new CursorPagination($next[1] ?? null);
        }
    };

    $list = $contract->readList(answered(
        ['items' => [['id' => '1']]],
        headers: ['link' => '<https://api.example.com/things?page=3>; rel="next", <https://api.example.com/things?page=9>; rel="last"'],
    ));

    expect($list->pagination)->toBeInstanceOf(CursorPagination::class)
        ->and($list->pagination->next)->toBe('3')
        ->and($list->items)->toHaveCount(1);
});

it('writes the body of a write as the values are', function (): void {
    expect(contract()->writeBody(['name' => 'Ada', 'billing_address' => ['zip_code' => '1000-100'], 'group' => '3']))
        ->toBe(['name' => 'Ada', 'billing_address' => ['zip_code' => '1000-100'], 'group' => '3']);
});

it('writes the version of a record in If-Match, between quotes, and nothing for a record with none', function (): void {
    expect(contract()->writeHeaders('7'))->toBe(['If-Match' => '"7"'])
        ->and(contract()->writeHeaders(null))->toBe([]);
});
