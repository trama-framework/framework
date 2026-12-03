<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use SensitiveParameter;

/**
 * What a person typed to sign in: the email, the password, and whatever else
 * the login page of a project asked for.
 */
final readonly class Credentials
{
    /**
     * @param  array<array-key, mixed>  $input  Every field the login page sent, the two above included.
     */
    public function __construct(
        public string $email,
        #[SensitiveParameter] public string $password,
        private array $input = [],
    ) {}

    /**
     * One more field of the login page of a project, as text. Empty when the
     * page did not send it.
     */
    public function string(string $name): string
    {
        $value = $this->input[$name] ?? '';

        return is_string($value) ? trim($value) : '';
    }
}
