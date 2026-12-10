<?php

declare(strict_types=1);

namespace Trama\Data\Api;

/**
 * The choices of an API, each with its default set. A contract receives it in
 * config(), changes what holds for the whole API, and returns it; a source
 * receives what its contract filled, in its own config(), and changes what
 * its endpoint has different. The choices are grouped by what they are
 * about: what goes in the request, and how the model meets the API.
 */
final class ApiConfig
{
    /** What goes in a call: its size, its order, its time, and its address. */
    public readonly ApiRequestConfig $request;

    /** How a payload becomes a model, and a model meets the names of the API. */
    public readonly ApiModelConfig $model;

    public function __construct()
    {
        $this->request = new ApiRequestConfig;
        $this->model = new ApiModelConfig;
    }

    /** A copy a source changes without changing the one of its contract. */
    public function __clone()
    {
        $this->request = clone $this->request;
        $this->model = clone $this->model;
    }
}
