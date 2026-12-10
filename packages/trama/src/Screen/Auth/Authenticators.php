<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use LogicException;
use Trama\Instantiator;
use Trama\Record\Recording;
use Trama\Screen\Panel\Panel;

/**
 * Builds the authenticator of a panel for one request: the calls it makes to
 * its API carry the trace id of that request and are noted in its record.
 *
 * @internal
 */
final readonly class Authenticators
{
    /** The methods an authenticator had for its choices, and where each is written now. */
    private const array MOVED = [
        'timeoutInSeconds' => '$config->request->timeout(...)',
        'refreshWhenSecondsLeft' => '$config->session->refreshWhenSecondsLeft(...)',
        'requiredFields' => '$config->form->requiredFields(...)',
    ];

    public function __construct(private Instantiator $instantiator) {}

    /** The authenticator of the panel, or null when the panel has no login. */
    public function of(Panel $panel, Recording $recording): ?Authenticator
    {
        $class = $panel->authenticator();

        if ($class === null) {
            return null;
        }

        $authenticator = $this->instantiator->make($class);

        // A choice still written as a method of its own would never be called: it is refused, with where it is written now.
        foreach (self::MOVED as $method => $now) {
            if (method_exists($authenticator, $method)) {
                throw new LogicException("The authenticator [{$class}] has {$method}(), which Trama no longer calls. Write the choice in config(AuthenticatorConfig \$config): {$now}.");
            }
        }

        $authenticator->resolvedConfig();
        $authenticator->recordIn($recording);

        return $authenticator;
    }
}
