<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Trama\ConfigException;

/**
 * The choices about how a payload becomes a model, and how a model meets the
 * names of the API.
 */
final class ApiModelConfig
{
    private bool $snakeCase = true;

    /** @var array<string, string> */
    private array $sortableAs = [];

    /**
     * Names are not converted: the API uses the names of the model, on the
     * way out and on the way in. By default they are converted between the
     * camelCase of the project and the snake_case of the API.
     */
    public function withoutSnakeCase(): static
    {
        $this->snakeCase = false;

        return $this;
    }

    /**
     * The name the API takes when a list is sorted by a field of the model,
     * where it is not the field converted as any name is: ['pushedAt' =>
     * 'pushed']. It holds for every order a call carries: the one of the
     * source, the first one of a table, and the one the person chooses on a
     * column. A field not named here is converted as any name is.
     *
     * @param  array<string, string>  $names  a field of the model, and the name the API sorts it by
     */
    public function sortableAs(array $names): static
    {
        foreach ($names as $field => $name) {
            // Written by a project: what it gave is checked, whatever its docblock said.
            $this->sortableAs[self::named($field)] = self::named($name);
        }

        return $this;
    }

    /** A field or a name of a sort, as a project wrote it: a text with at least one character. */
    private static function named(mixed $name): string
    {
        if (! is_string($name) || trim($name) === '') {
            throw new ConfigException('A field and the name the API sorts it by each have at least one character: sortableAs([\'pushedAt\' => \'pushed\']).');
        }

        return $name;
    }

    /** Whether names are converted between camelCase and snake_case. */
    public function convertsToSnakeCase(): bool
    {
        return $this->snakeCase;
    }

    /**
     * The fields of the model and the name the API sorts each by.
     *
     * @return array<string, string>
     */
    public function resolvedSortableAs(): array
    {
        return $this->sortableAs;
    }
}
