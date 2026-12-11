<?php

declare(strict_types=1);

use Trama\Data\User;

/*
 * Who is signed in: an API knows the person by an email, by a username, or by both.
 */

it('is a person known by an email alone, by a username alone, or by both', function (): void {
    expect(new User('1', 'Ana Souza', 'ana@example.com'))->toHaveProperties(['email' => 'ana@example.com', 'username' => null])
        ->and(new User('2', 'Ana of Acme', username: 'acme-ana'))->toHaveProperties(['email' => null, 'username' => 'acme-ana'])
        ->and(new User('3', 'Ana of Acme', 'ana@acme.example', 'acme-ana'))->toHaveProperties(['email' => 'ana@acme.example', 'username' => 'acme-ana']);
});

it('refuses a person with neither an email nor a username, and says what an authenticator gives', function (?string $email, ?string $username): void {
    expect(fn (): User => new User('7', 'Nobody', $email, $username))
        ->toThrow(LogicException::class, 'The user [7] has neither an email nor a username. An authenticator gives the email, the username, or both.');
})->with([
    'both null' => [null, null],
    'both blank' => ['', ''],
]);
