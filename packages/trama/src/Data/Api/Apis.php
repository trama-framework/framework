<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use Psr\Log\LoggerInterface;
use Trama\Data\Session;
use Trama\Instantiator;

/**
 * Hands a source the Api tool of the API it talks to, for the person who is
 * signed in. A panel can talk to several APIs: there is one tool for each
 * contract.
 */
final class Apis
{
    /** @var array<class-string<ApiContract>, Api> */
    private array $apis = [];

    public function __construct(
        private readonly Instantiator $instantiator,
        private readonly Factory $http,
        private readonly Translator $translator,
        public readonly Session $session,
        private readonly LoggerInterface $logger,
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
            $this->logger,
        );
    }
}
