<?php

declare(strict_types=1);

use Trama\Data\Pagination;

it('carries what the API reported', function (): void {
    $pagination = new Pagination(total: 95, page: 2, pageSize: 25, totalPages: 4);

    expect($pagination->total)->toBe(95)
        ->and($pagination->page)->toBe(2)
        ->and($pagination->pageSize)->toBe(25)
        ->and($pagination->totalPages)->toBe(4);
});

it('cannot be changed after it is built', function (): void {
    $pagination = new Pagination(total: 95, page: 2, pageSize: 25, totalPages: 4);

    expect(fn () => $pagination->page = 3)->toThrow(Error::class);
});
