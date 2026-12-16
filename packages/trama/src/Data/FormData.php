<?php

declare(strict_types=1);

namespace Trama\Data;

use BackedEnum;
use LogicException;

/**
 * The values of one form, as the person left them: one for each field of the
 * form, by the name of the field. It arrives in $context->formData, in the
 * method of a submit, and a source sends it when it writes.
 *
 * A name with a dot reaches a nested object: "billingAddress.zipCode". Each
 * reader answers the value as one type, and never invents one: a name the
 * form does not have is refused, as a defect of whoever wrote it, and a value
 * that is not of the type asked, which may be what a person typed, throws a
 * FormDataException that names it.
 */
final readonly class FormData
{
    /**
     * @param  array<string, mixed>  $values  the values, nested as their names with a dot say
     */
    public function __construct(private array $values = []) {}

    /** A text. A number is read as its text, and a field left empty is the empty text. */
    public function string(string $name): string
    {
        $value = $this->value($name);

        return match (true) {
            $value === null => '',
            is_string($value) => $value,
            is_int($value), is_float($value) => (string) $value,
            default => throw FormDataException::wrongType($name, 'a text', $value),
        };
    }

    /** A whole number: one, or a text that writes one, as a field of a form holds it. */
    public function int(string $name): int
    {
        $value = $this->value($name);

        return match (true) {
            is_int($value) => $value,
            is_string($value) && preg_match('/^-?\d+$/', trim($value)) === 1 => (int) trim($value),
            default => throw FormDataException::wrongType($name, 'a whole number', $value),
        };
    }

    /** A number: one, or a text that writes one, as a field of a form holds it. */
    public function float(string $name): float
    {
        $value = $this->value($name);

        return match (true) {
            is_int($value), is_float($value) => (float) $value,
            is_string($value) && is_numeric(trim($value)) => (float) trim($value),
            default => throw FormDataException::wrongType($name, 'a number', $value),
        };
    }

    /** A yes or no: true or false, as a checkbox holds it, or the texts "true", "false", "1" and "0". */
    public function bool(string $name): bool
    {
        $value = $this->value($name);

        return match (true) {
            is_bool($value) => $value,
            $value === 'true', $value === '1', $value === 1 => true,
            $value === 'false', $value === '0', $value === 0 => false,
            default => throw FormDataException::wrongType($name, 'a yes or no', $value),
        };
    }

    /**
     * A case of an enum, by the value the field holds.
     *
     * @template E of BackedEnum
     *
     * @param  class-string<E>  $enum
     * @return E
     */
    public function enum(string $name, string $enum): BackedEnum
    {
        $value = $this->value($name);

        if (is_int($value) || is_string($value)) {
            foreach ($enum::cases() as $case) {
                if ((string) $case->value === (string) $value) {
                    return $case;
                }
            }
        }

        throw FormDataException::wrongType($name, "a case of {$enum}", $value);
    }

    /**
     * A list, or a nested object, as it is.
     *
     * @return array<array-key, mixed>
     */
    public function array(string $name): array
    {
        $value = $this->value($name);

        return is_array($value) ? $value : throw FormDataException::wrongType($name, 'a list', $value);
    }

    /**
     * The same values with one changed, or added: with('name', 'Ada'). A name
     * with a dot writes inside a nested object.
     */
    public function with(string $name, mixed $value): self
    {
        $values = $this->values;
        $at = &$values;

        foreach (explode('.', $name) as $piece) {
            if (! is_array($at)) {
                $at = [];
            }

            $at = &$at[$piece];
        }

        $at = $value;

        /** @var array<string, mixed> $values */
        return new self($values);
    }

    /**
     * Every value, nested as the names with a dot say: what a source sends.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->values;
    }

    private function value(string $name): mixed
    {
        $at = $this->values;

        foreach (explode('.', $name) as $piece) {
            if (! is_array($at) || ! array_key_exists($piece, $at)) {
                throw new LogicException("The form has no value named [{$name}]. Its values: ".($this->names($this->values) === [] ? 'none' : implode(', ', $this->names($this->values))).'. Write the name as the field of the form has it.');
            }

            $at = $at[$piece];
        }

        return $at;
    }

    /**
     * The names of the values, with a dot for the nested ones.
     *
     * @param  array<array-key, mixed>  $values
     * @return list<string>
     */
    private function names(array $values, string $under = ''): array
    {
        $names = [];

        foreach ($values as $name => $value) {
            $names = is_array($value) && ! array_is_list($value)
                ? [...$names, ...$this->names($value, $under.$name.'.')]
                : [...$names, $under.$name];
        }

        return $names;
    }
}
