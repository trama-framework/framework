<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * One record that came from a source, typed and immutable.
 *
 * A model is a final readonly class with a constructor and public
 * properties: no persistence, and it never calls an API. It may have computed
 * properties, each a property with a get and a declared type, which derive
 * or format what the model holds; PHP refuses one in a readonly class, so
 * such a model is a final class whose properties are all readonly. A model
 * has no set. Two properties are asked of every model, so the framework can
 * read them without guessing.
 */
interface Model
{
    public string $id { get; }

    public Meta $meta { get; }
}
