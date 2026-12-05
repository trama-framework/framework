<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

use Illuminate\Contracts\Config\Repository;
use Trama\Data\Environment;
use Trama\Screen\Panel\Panel;

/**
 * Whether the debug plugin works here. It works only in debug mode, and an
 * environment variable turns it off there too: TRAMA_DEBUG_PANEL=false.
 *
 * @internal
 */
final readonly class DebugSwitch
{
    public function __construct(
        private Repository $config,
        private Environment $environment,
    ) {}

    public function on(): bool
    {
        return $this->config->get('app.debug') === true && $this->environment->nullableBool('TRAMA_DEBUG_PANEL') !== false;
    }

    /**
     * Whether what the debug plugin alone needs is done for a panel: the
     * markers in the middleware of its routes, and the redirects that wait
     * in the session. Only for a panel that names the plugin, and only while
     * the plugin works.
     */
    public function watches(Panel $panel): bool
    {
        if (! $this->on()) {
            return false;
        }

        foreach ($panel->plugins() as $plugin) {
            if (is_a($plugin, DebugPlugin::class, true)) {
                return true;
            }
        }

        return false;
    }
}
