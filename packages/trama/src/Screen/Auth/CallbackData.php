<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use SensitiveParameter;

/**
 * What came back with a person who signed in somewhere else: the parameters
 * of the address, such as the "code" of OAuth.
 */
final readonly class CallbackData
{
    /**
     * @param  array<array-key, mixed>  $query  The parameters of the address the person came back to.
     * @param  string  $callbackUrl  The address the person came back to, as it was given to redirectTo().
     */
    public function __construct(
        #[SensitiveParameter] private array $query,
        public string $callbackUrl,
    ) {}

    /** One parameter, as text. Empty when it did not come. */
    public function string(string $name): string
    {
        $value = $this->query[$name] ?? '';

        return is_string($value) ? trim($value) : '';
    }
}
