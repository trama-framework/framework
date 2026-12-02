<?php

declare(strict_types=1);

use Trama\Data\Session;
use Trama\Data\User;

function sessionWith(array $scopes): Session
{
    return new Session('token', new DateTimeImmutable('2026-11-23T18:00:00Z'), new User('42', 'Ana Souza', 'ana@example.com'), $scopes);
}

it('has the scopes the API sent', function (): void {
    $session = sessionWith(['customers.read', 'orders.*']);

    expect($session->hasScope('customers.read'))->toBeTrue()
        ->and($session->hasScope('customers.delete'))->toBeFalse()
        ->and($session->hasScope('orders.delete'))->toBeTrue()
        ->and($session->hasScope('groups.read'))->toBeFalse();
});

it('covers everything with a lone wildcard', function (): void {
    expect(sessionWith(['*'])->hasScope('anything.at-all'))->toBeTrue();
});

it('has nothing without scopes', function (): void {
    expect(sessionWith([])->hasScope('customers.read'))->toBeFalse();
});
