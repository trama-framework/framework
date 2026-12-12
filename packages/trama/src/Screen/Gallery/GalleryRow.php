<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use ArrayAccess;
use LogicException;
use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * One row of a table of the gallery: a record whose fields a story writes as
 * it wants, read by name as a column reads a field of a model.
 *
 * @internal
 *
 * @implements ArrayAccess<string, mixed>
 */
final readonly class GalleryRow implements ArrayAccess, Model
{
    /**
     * @param  array<string, mixed>  $values  its fields, by name; a field may hold others
     */
    public function __construct(
        public string $id,
        public Meta $meta,
        public array $values,
    ) {}

    /** A field, as text: what it holds, written, or null when it holds nothing or something that is not a value. */
    public function text(string $field): ?string
    {
        $value = data_get($this->values, $field);

        return is_scalar($value) ? (string) $value : null;
    }

    /** Whether a field holds true. */
    public function isTrue(string $field): bool
    {
        return data_get($this->values, $field) === true;
    }

    /**
     * Every text a path reaches, as data_get() reads it: "labels.*.name" for the name of each label.
     *
     * @return list<string>
     */
    public function texts(string $path): array
    {
        $found = data_get($this->values, $path);

        return is_array($found) ? array_values(array_map(strval(...), array_filter($found, is_scalar(...)))) : [];
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists($offset, $this->values);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->values[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException('A row of the gallery is a record: it does not change.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException('A row of the gallery is a record: it does not change.');
    }
}
