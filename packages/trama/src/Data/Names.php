<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * The two ways of writing a name: camelCase in the project, snake_case in
 * most APIs. A source translates between them.
 *
 * @internal
 */
final readonly class Names
{
    /** billingAddress.zipCode becomes billing_address.zip_code */
    public static function toSnakeCase(string $name): string
    {
        return strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '_', $name));
    }

    /** billing_address becomes billingAddress */
    public static function toCamelCase(string $name): string
    {
        return (string) preg_replace_callback('/_+([a-z0-9])/', static fn (array $match): string => strtoupper($match[1]), $name);
    }

    /**
     * The names of an object and of every object inside it, in camelCase.
     * The values are left as they are.
     *
     * @param  array<array-key, mixed>  $attributes
     * @return array<array-key, mixed>
     */
    public static function keysToCamelCase(array $attributes): array
    {
        $converted = [];

        foreach ($attributes as $name => $value) {
            $converted[is_string($name) ? self::toCamelCase($name) : $name] = is_array($value) ? self::keysToCamelCase($value) : $value;
        }

        return $converted;
    }
}
