<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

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
    public function __construct(private Instantiator $instantiator) {}

    /** The authenticator of the panel, or null when the panel has no login. */
    public function of(Panel $panel, Recording $recording): ?Authenticator
    {
        $class = $panel->authenticator();

        if ($class === null) {
            return null;
        }

        $authenticator = $this->instantiator->make($class);
        $authenticator->recordIn($recording);

        return $authenticator;
    }
}
