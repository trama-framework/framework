<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Closure;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use Trama\Data\Session;
use Trama\Instantiator;
use Trama\Record\Recording;

/**
 * Hands a source the Api tool of the API it talks to, for the person who is
 * signed in. A panel can talk to several APIs: there is one tool for each
 * contract.
 */
final class Apis
{
    /** @var array<class-string<ApiContract>, Api> */
    private array $apis = [];

    /**
     * @internal It is built by Trama, for one source and one request.
     *
     * @param  Recording  $recording  the record of the request the source works for
     * @param  string  $source  the class of the source these tools are handed to
     */
    public function __construct(
        private readonly Instantiator $instantiator,
        private readonly Factory $http,
        private readonly Translator $translator,
        public readonly Session $session,
        private readonly Recording $recording,
        private readonly string $source,
        private readonly ApiConfigs $configs = new ApiConfigs,
    ) {}

    /**
     * The Api tool of an API contract, with the configuration its contract
     * fills and the source changes. It is built once and kept.
     *
     * @param  class-string<ApiContract>  $contract
     * @param  ?Closure(ApiConfig): ApiConfig  $configure  the config() of the source, or null for the one of the contract as it is
     */
    public function of(string $contract, ?Closure $configure = null): Api
    {
        if (isset($this->apis[$contract])) {
            return $this->apis[$contract];
        }

        // The contract is built here, and its choices are read once, here: a choice that makes no sense is refused now.
        $built = $this->instantiator->make($contract);
        $config = $this->configs->of($built);

        return $this->apis[$contract] = new Api(
            $this->http,
            $this->translator,
            $built,
            $configure === null ? $config : $this->configs->ofSource($config, $configure, $this->source),
            $this->session,
            $this->recording,
            $this->source,
        );
    }
}
