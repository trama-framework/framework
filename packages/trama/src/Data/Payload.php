<?php

declare(strict_types=1);

namespace Trama\Data;

use BackedEnum;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Exception;

/**
 * What an API answered for one record, read by name and by type.
 *
 * A reader never invents a value: an attribute that is missing, or of another
 * type, throws a PayloadException that names it. The readers that start with
 * "nullable" accept an attribute that is null or absent.
 */
final readonly class Payload
{
    /**
     * @param  array<array-key, mixed>  $attributes  With the names the models use, in camelCase.
     * @param  string  $path  Where this payload sits inside the record, for the messages of errors.
     */
    public function __construct(
        private array $attributes,
        private Meta $meta = new Meta,
        private string $path = '',
    ) {}

    /** An attribute that is text. */
    public function string(string $name): string
    {
        return $this->nullableString($name) ?? throw PayloadException::missing($this->path.$name);
    }

    /** A number is accepted and read as text, for an API that sends a numeric id. */
    public function nullableString(string $name): ?string
    {
        $value = $this->attributes[$name] ?? null;

        return match (true) {
            $value === null, is_string($value) => $value,
            is_int($value) => (string) $value,
            default => throw PayloadException::wrongType($this->path.$name, 'a string', $value),
        };
    }

    /** An attribute that is an integer. */
    public function int(string $name): int
    {
        return $this->nullableInt($name) ?? throw PayloadException::missing($this->path.$name);
    }

    /** An attribute that is an integer, or null. */
    public function nullableInt(string $name): ?int
    {
        $value = $this->attributes[$name] ?? null;

        return $value === null || is_int($value)
            ? $value
            : throw PayloadException::wrongType($this->path.$name, 'an integer', $value);
    }

    /** An attribute that is a number. */
    public function float(string $name): float
    {
        return $this->nullableFloat($name) ?? throw PayloadException::missing($this->path.$name);
    }

    /** An integer is accepted: JSON writes 10.0 as 10. */
    public function nullableFloat(string $name): ?float
    {
        $value = $this->attributes[$name] ?? null;

        return match (true) {
            $value === null, is_float($value) => $value,
            is_int($value) => (float) $value,
            default => throw PayloadException::wrongType($this->path.$name, 'a number', $value),
        };
    }

    /** An attribute that is true or false. */
    public function bool(string $name): bool
    {
        return $this->nullableBool($name) ?? throw PayloadException::missing($this->path.$name);
    }

    /** An attribute that is true or false, or null. */
    public function nullableBool(string $name): ?bool
    {
        $value = $this->attributes[$name] ?? null;

        return $value === null || is_bool($value)
            ? $value
            : throw PayloadException::wrongType($this->path.$name, 'a boolean', $value);
    }

    /** An attribute that is a moment written as text, answered in the time zone of the application. */
    public function dateTime(string $name): DateTimeImmutable
    {
        return $this->nullableDateTime($name) ?? throw PayloadException::missing($this->path.$name);
    }

    /**
     * A moment written as text, the way ISO 8601 does: 2026-11-23T18:00:00Z.
     * It is answered in the time zone of the application, the one of
     * config('app.timezone'), which Laravel gives PHP when it starts: the
     * same instant, with another offset. So a column, a display and a
     * computed property of a model show the same hour.
     */
    public function nullableDateTime(string $name): ?DateTimeImmutable
    {
        return $this->moment($name, 'a date and time')?->setTimezone(new DateTimeZone(date_default_timezone_get()));
    }

    /** An attribute that is a day written as text. */
    public function date(string $name): DateTimeImmutable
    {
        return $this->nullableDate($name) ?? throw PayloadException::missing($this->path.$name);
    }

    /**
     * A day written as text, the way ISO 8601 does: 2026-12-14. A day has no
     * hour and is never moved by a time zone: nothing is converted. It is
     * answered at midnight of that day; of a text that has an hour and an
     * offset, the day it says in that offset.
     */
    public function nullableDate(string $name): ?DateTimeImmutable
    {
        return $this->moment($name, 'a date')?->setTime(0, 0);
    }

    /**
     * What a text of an attribute says as a date, as it is written, or null
     * for an attribute that is null or absent.
     *
     * @param  string  $expected  what the attribute should be, as a refusal says it
     */
    private function moment(string $name, string $expected): ?DateTimeImmutable
    {
        $value = $this->attributes[$name] ?? null;

        if ($value === null) {
            return null;
        }

        try {
            return is_string($value) && $value !== ''
                ? new DateTimeImmutable($value)
                : throw PayloadException::wrongType($this->path.$name, $expected, $value);
        } catch (Exception $exception) {
            throw $exception instanceof PayloadException
                ? $exception
                : PayloadException::wrongType($this->path.$name, $expected, $value);
        }
    }

    /**
     * An attribute that is the value of one case of an enum.
     *
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return T
     */
    public function enum(string $name, string $enum): BackedEnum
    {
        return $this->nullableEnum($name, $enum) ?? throw PayloadException::missing($this->path.$name);
    }

    /**
     * An attribute that is the value of one case of an enum, or null.
     *
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return ?T
     */
    public function nullableEnum(string $name, string $enum): ?BackedEnum
    {
        $value = $this->attributes[$name] ?? null;

        if ($value === null) {
            return null;
        }

        $case = is_string($value) || is_int($value) ? $enum::tryFrom($value) : null;

        return $case ?? throw PayloadException::wrongType(
            $this->path.$name,
            'one of '.implode(', ', array_map(static fn (BackedEnum $case): string => (string) $case->value, $enum::cases())),
            $value,
        );
    }

    /** An attribute that is a reference to another record. */
    public function ref(string $name): Ref
    {
        return $this->nullableRef($name) ?? throw PayloadException::missing($this->path.$name);
    }

    /** A reference is an object with "id" and "label". */
    public function nullableRef(string $name): ?Ref
    {
        $reference = $this->nullableNested($name);

        return $reference === null ? null : new Ref($reference->string('id'), $reference->string('label'));
    }

    /** An object inside the record, to be read the same way. */
    public function nested(string $name): self
    {
        return $this->nullableNested($name) ?? throw PayloadException::missing($this->path.$name);
    }

    /** An object inside the record, or null. */
    public function nullableNested(string $name): ?self
    {
        $value = $this->attributes[$name] ?? null;

        if ($value === null) {
            return null;
        }

        return is_array($value) && ($value === [] || ! array_is_list($value))
            ? new self($value, path: $this->path.$name.'.')
            : throw PayloadException::wrongType($this->path.$name, 'an object', $value);
    }

    /**
     * A list of objects. Each one is handed to the function as a payload, and
     * the list of what the function returns is the result.
     *
     * @template T
     *
     * @param  Closure(self): T  $each
     * @return list<T>
     */
    public function array(string $name, Closure $each): array
    {
        $value = $this->attributes[$name] ?? throw PayloadException::missing($this->path.$name);

        if (! is_array($value) || ! array_is_list($value)) {
            throw PayloadException::wrongType($this->path.$name, 'a list', $value);
        }

        $items = [];

        foreach ($value as $index => $item) {
            $items[] = is_array($item)
                ? $each(new self($item, path: "{$this->path}{$name}.{$index}."))
                : throw PayloadException::wrongType("{$this->path}{$name}.{$index}", 'an object', $item);
        }

        return $items;
    }

    /** The version of the record and what the person may do with it. Empty when the API sent none. */
    public function meta(): Meta
    {
        return $this->meta;
    }
}
