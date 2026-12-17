<?php

declare(strict_types=1);

namespace Trama\Data;

use LogicException;
use ReflectionClass;
use ReflectionProperty;

/**
 * A record as the person saw it: a copy of the record as it is now, with the
 * version it had when the person opened what writes it. A write sends that
 * version, so the API refuses it over a record another person changed
 * meanwhile. The record itself is never changed: a model is immutable, and
 * the copy is a new one, each property as it was but its meta.
 *
 * @internal
 */
final readonly class AsSeen
{
    /**
     * @template T of Model
     *
     * @param  T  $record  the record as it was read now
     * @param  ?string  $version  the version the person saw, or null when the record had none
     * @return T
     */
    public function of(Model $record, ?string $version): Model
    {
        if ($record->meta->version === $version) {
            return $record;
        }

        $class = new ReflectionClass($record);
        $copy = $class->newInstanceWithoutConstructor();

        foreach ($class->getProperties() as $property) {
            // A computed property holds nothing of its own: it reads the others.
            if ($property->isStatic() || $property->isVirtual()) {
                continue;
            }

            $this->copy($property, $record, $copy, $version);
        }

        if ($copy->meta->version !== $version) {
            throw new LogicException('The record ['.$record::class.'] keeps its meta somewhere a copy cannot reach. A model has a public property $meta, of the type Meta.');
        }

        return $copy;
    }

    private function copy(ReflectionProperty $property, Model $record, Model $copy, ?string $version): void
    {
        if (! $property->isInitialized($record)) {
            return;
        }

        $value = $property->getValue($record);

        // The one value the copy changes: the version, inside the meta.
        if ($property->getName() === 'meta' && $value instanceof Meta) {
            $value = $value->withVersion($version);
        }

        $property->setValue($copy, $value);
    }
}
