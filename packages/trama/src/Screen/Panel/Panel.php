<?php

declare(strict_types=1);

namespace Trama\Screen\Panel;

use Closure;
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Theme\TramaTheme;

/**
 * The application shell: its base address, its theme and what it contains.
 */
abstract class Panel
{
    /**
     * The base address of the panel, like "/admin".
     */
    abstract public function path(): string;

    /**
     * The name shown in the shell and in the title of the browser tab.
     */
    public function name(): string
    {
        return 'Trama';
    }

    /**
     * The class that gives the panel its look. The default is the theme of Trama.
     *
     * @return class-string<TramaTheme>
     */
    public function theme(): string
    {
        return TramaTheme::class;
    }

    /**
     * The class that signs people in. A panel that names one is closed: every
     * page of it asks for a session. The default is no login at all.
     *
     * @return ?class-string<Authenticator>
     */
    public function authenticator(): ?string
    {
        return null;
    }

    /**
     * The routes of the panel, to be handed to the router of the application:
     *
     *     Route::group([], AdminPanel::routes());
     *
     * @return Closure(): void
     */
    final public static function routes(): Closure
    {
        return static function (): void {
            app()->make(PanelRoutes::class)->register(static::class);
        };
    }
}
