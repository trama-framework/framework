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

    /** The label of a field read from its name: billingAddress.zipCode is "Zip code", is_active is "Is active". */
    public static function label(string $name): string
    {
        $property = substr((string) strrchr('.'.$name, '.'), 1);

        return ucfirst(trim(self::words($property)));
    }

    /** The words of a name, in lower case: zipCode is "zip code", is_active is "is active". */
    public static function words(string $name): string
    {
        return strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])|[_-]+/', ' ', $name));
    }

    /**
     * The name of a class without its namespace, and without a suffix it
     * ends with: Trama\Screen\Table\OrderItemTable with "Table" is
     * OrderItem.
     */
    public static function shortClass(string $class, string $suffix = ''): string
    {
        $short = substr((string) strrchr('\\'.$class, '\\'), 1);

        return $suffix !== '' && str_ends_with($short, $suffix) && $short !== $suffix ? substr($short, 0, -strlen($suffix)) : $short;
    }

    /**
     * The names of an object and of every object inside it, in snake_case.
     * The values are left as they are.
     *
     * @param  array<array-key, mixed>  $attributes
     * @return array<array-key, mixed>
     */
    public static function keysToSnakeCase(array $attributes): array
    {
        $converted = [];

        foreach ($attributes as $name => $value) {
            $converted[is_string($name) ? self::toSnakeCase($name) : $name] = is_array($value) ? self::keysToSnakeCase($value) : $value;
        }

        return $converted;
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
