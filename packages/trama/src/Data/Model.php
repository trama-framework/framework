<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * One record that came from a source, typed and immutable.
 *
 * A model is a final readonly class with a constructor and public properties,
 * and nothing else: no behaviour and no persistence. Two properties are asked
 * of every model, so the framework can read them without guessing.
 */
interface Model
{
    public string $id { get; }

    public Meta $meta { get; }
}
