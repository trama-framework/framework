<?php

declare(strict_types=1);

namespace Trama\Data\Api;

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
    ) {}

    /**
     * The Api tool of an API contract. It is built once and kept.
     *
     * @param  class-string<ApiContract>  $contract
     */
    public function of(string $contract): Api
    {
        return $this->apis[$contract] ??= new Api(
            $this->http,
            $this->translator,
            $this->instantiator->make($contract),
            $this->session,
            $this->recording,
            $this->source,
        );
    }
}
