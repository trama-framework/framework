<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Closure;
use Trama\ConfigReader;

/**
 * Reads the configuration of an API contract, once, where the contract is
 * built. A choice given a value that makes no sense is refused here, with the
 * contract named, and so is a contract that still writes a choice as a method
 * of its own, which Trama would never call.
 *
 * @internal
 */
final readonly class ApiConfigs
{
    /** The methods a contract had for its choices, and where each is written now. */
    private const array MOVED_OF_A_CONTRACT = [
        'timeoutInSeconds' => '$config->request->timeout(...)',
        'readRetries' => '$config->request->readRetries(...)',
        'hiddenQueryNames' => '$config->request->url->hideKeys(...)',
    ];

    /** The methods a source had for its choices, and where each is written now. */
    private const array MOVED_OF_A_SOURCE = [
        'autoConvertToSnakeCase' => '$config->model->withoutSnakeCase(), when the API uses the names of the model',
    ];

    public function of(ApiContract $contract): ApiConfig
    {
        ConfigReader::refuseMoved($contract, 'API contract', self::MOVED_OF_A_CONTRACT, 'ApiConfig');

        return ConfigReader::read($contract, 'API contract', static fn (): ApiConfig => $contract->config(new ApiConfig));
    }

    /**
     * Refuses a source that still writes a choice as a method of its own,
     * which Trama would never call.
     *
     * @param  class-string  $source
     */
    public static function refuseMovedOfASource(string $source): void
    {
        ConfigReader::refuseMoved($source, 'source', self::MOVED_OF_A_SOURCE, 'ApiConfig');
    }

    /**
     * The configuration of one source: a copy of what its contract filled,
     * changed by the source where its endpoint has something different.
     *
     * @param  Closure(ApiConfig): ApiConfig  $configure  the config() of the source
     * @param  string  $source  the class of the source, named when a choice is refused
     */
    public function ofSource(ApiConfig $contract, Closure $configure, string $source): ApiConfig
    {
        return ConfigReader::read($source, 'source', static fn (): ApiConfig => $configure(clone $contract));
    }
}
