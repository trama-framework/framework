<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use LogicException;
use Trama\ConfigException;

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
    private const array MOVED = [
        'timeoutInSeconds' => '$config->calls->timeout(...)',
        'readRetries' => '$config->calls->readRetries(...)',
        'hiddenQueryNames' => '$config->query->hide(...)',
    ];

    public function of(ApiContract $contract): ApiConfig
    {
        foreach (self::MOVED as $method => $now) {
            if (method_exists($contract, $method)) {
                throw new LogicException('The API contract ['.$contract::class."] has {$method}(), which Trama no longer calls. Write the choice in config(ApiConfig \$config): {$now}.");
            }
        }

        try {
            return $contract->config(new ApiConfig);
        } catch (ConfigException $refused) {
            throw new LogicException('The API contract ['.$contract::class.'] wrote a choice that makes no sense in config(): '.$refused->getMessage(), previous: $refused);
        }
    }
}
