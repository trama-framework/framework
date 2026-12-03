<?php

declare(strict_types=1);

namespace Trama;

use Dotenv\Dotenv;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Env;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use LogicException;
use Trama\Data\Environment;
use Trama\Data\Session;
use Trama\Inherited\Support\SupportServiceProvider;
use Trama\Screen\Assets\AssetFiles;
use Trama\Screen\Gallery\GalleryStory;
use Trama\Screen\Http\AssetController;
use Trama\Screen\Http\RequireSession;

/**
 * @internal
 */
final class TramaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(SupportServiceProvider::class);

        $this->app->singleton(AssetFiles::class, fn (): AssetFiles => new AssetFiles(
            url: $this->app->make(UrlGenerator::class),
            directory: __DIR__.'/../dist',
        ));

        // Who is signed in, for whatever serves the request: a source, through its Api tool.
        // The application handed to the function is the one serving the request, which matters when a server keeps several.
        $this->app->bind(Session::class, function (Application $app): Session {
            $session = $app->make(Request::class)->attributes->get(RequireSession::ATTRIBUTE);

            return $session instanceof Session
                ? $session
                : throw new LogicException('Nobody is signed in. A source can only be used in a panel that has a login, on a page behind it.');
        });

        $this->app->singleton(Environment::class, function (): Environment {
            $this->loadTheEnvironmentFile();

            return new Environment;
        });
    }

    /**
     * Laravel stops reading the .env file once the configuration is cached,
     * and Trama reads environment variables directly, not through a
     * configuration file. So the file is read here in that case, the same way
     * Laravel reads it. Variables already set in the real environment win.
     */
    private function loadTheEnvironmentFile(): void
    {
        if (! $this->app instanceof Application || ! $this->app->configurationIsCached()) {
            return;
        }

        Dotenv::create(Env::getRepository(), $this->app->environmentPath(), $this->app->environmentFile())->safeLoad();
    }

    public function boot(Router $router): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'trama');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'trama');

        Livewire::component('trama-gallery-story', GalleryStory::class);

        $router
            ->get('trama/assets/{file}', AssetController::class)
            ->where('file', '[A-Za-z0-9/_.-]+')
            ->name('trama.asset');
    }
}
