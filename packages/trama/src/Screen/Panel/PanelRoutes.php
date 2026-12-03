<?php

declare(strict_types=1);

namespace Trama\Screen\Panel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Routing\Router;
use LogicException;
use Trama\Instantiator;
use Trama\Screen\Auth\RedirectAuthenticator;
use Trama\Screen\Http\GalleryController;
use Trama\Screen\Http\LoginController;
use Trama\Screen\Http\LogoutController;
use Trama\Screen\Http\PanelHomeController;
use Trama\Screen\Http\RequireSession;
use Trama\Screen\Http\ThemeFontController;
use Trama\Screen\Http\ThemeLogoController;

/**
 * Turns a panel into routes. Internal: a project hands Panel::routes() to the router.
 *
 * @internal
 */
final readonly class PanelRoutes
{
    public function __construct(
        private Router $router,
        private Instantiator $instantiator,
        private Repository $config,
    ) {}

    /**
     * @param  class-string<Panel>  $panelClass
     */
    public function register(string $panelClass): void
    {
        $panel = $this->instantiator->make($panelClass);
        $key = self::key($panel);

        $this->refuseTakenAddress($panelClass, $panel, $key);

        $this->router
            ->prefix(trim($panel->path(), '/'))
            ->group(function () use ($panelClass, $panel, $key): void {
                // A panel applies no middleware of its own, with one exception: a
                // panel that has a login asks for a session on its pages.
                $this->router
                    ->get('/', PanelHomeController::class)
                    ->middleware($panel->authenticator() === null ? [] : [RequireSession::class])
                    ->defaults('panelClass', $panelClass)
                    ->name("trama.{$key}.home");

                if ($panel->authenticator() !== null) {
                    $this->router
                        ->get('login', [LoginController::class, 'show'])
                        ->defaults('panelClass', $panelClass)
                        ->name("trama.{$key}.login");

                    // How the person signs in decides the routes: a form is sent,
                    // or the person leaves and comes back.
                    if (is_a($panel->authenticator(), RedirectAuthenticator::class, true)) {
                        $this->router
                            ->get('login/redirect', [LoginController::class, 'leave'])
                            ->defaults('panelClass', $panelClass)
                            ->name("trama.{$key}.login.leave");

                        $this->router
                            ->get('login/callback', [LoginController::class, 'callback'])
                            ->defaults('panelClass', $panelClass)
                            ->name("trama.{$key}.login.callback");
                    } else {
                        $this->router
                            ->post('login', [LoginController::class, 'send'])
                            ->defaults('panelClass', $panelClass)
                            ->name("trama.{$key}.login.send");
                    }

                    $this->router
                        ->post('logout', LogoutController::class)
                        ->defaults('panelClass', $panelClass)
                        ->name("trama.{$key}.logout");
                }

                // Every component in its states, for whoever builds a panel. Not for production.
                if ($this->config->get('app.debug') === true) {
                    $this->router
                        ->get('_trama/gallery/{story?}', GalleryController::class)
                        ->where('story', '[a-z0-9-]+')
                        ->defaults('panelClass', $panelClass)
                        ->name("trama.{$key}.gallery");
                }

                $this->router
                    ->get('_trama/fonts/{index}', ThemeFontController::class)
                    ->whereNumber('index')
                    ->defaults('themeClass', $panel->theme())
                    ->name("trama.{$key}.font");

                $this->router
                    ->get('_trama/logo/{version}', ThemeLogoController::class)
                    ->whereIn('version', ['light', 'dark'])
                    ->defaults('themeClass', $panel->theme())
                    ->name("trama.{$key}.logo");
            });
    }

    /**
     * Two panels at one address would overwrite each other without a word.
     *
     * @param  class-string<Panel>  $panelClass
     */
    private function refuseTakenAddress(string $panelClass, Panel $panel, string $key): void
    {
        // The router indexes names late, so the routes are read one by one.
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            if ($route->getName() !== "trama.{$key}.home") {
                continue;
            }

            $other = $route->defaults['panelClass'] ?? null;

            throw new LogicException(sprintf(
                'The panels [%s] and [%s] have the same address [%s]. Every panel needs its own path().',
                is_string($other) ? $other : 'unknown',
                $panelClass,
                $panel->path(),
            ));
        }
    }

    /**
     * The name of a panel in route names and CSS classes, taken from its address.
     */
    public static function key(Panel $panel): string
    {
        $key = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($panel->path())), '-');

        return $key === '' ? 'root' : $key;
    }
}
