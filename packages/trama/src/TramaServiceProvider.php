<?php

declare(strict_types=1);

namespace Trama;

use Closure;
use Dotenv\Dotenv;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Env;
use Illuminate\Support\ServiceProvider;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;
use Livewire\Mechanisms\DataStore;
use Trama\Data\Environment;
use Trama\Inherited\Support\SupportServiceProvider;
use Trama\Screen\Assets\AssetFiles;
use Trama\Screen\Block\ActionsBlockComponent;
use Trama\Screen\Block\BlockComponent;
use Trama\Screen\Block\DisplayBlockComponent;
use Trama\Screen\Block\FormBlockComponent;
use Trama\Screen\Block\PageOverComponent;
use Trama\Screen\Block\TableBlockComponent;
use Trama\Screen\Block\WhatWasAsked;
use Trama\Screen\Gallery\GalleryStory;
use Trama\Screen\Gallery\GalleryTable;
use Trama\Screen\Http\AssetController;
use Trama\Screen\Http\FindsTheSession;
use Trama\Screen\Page\PageOverHost;

use function Livewire\on;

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

        // Who is signed in is not here, on purpose: the container does not know
        // the session. It is handed to a source by whoever builds it (Sources).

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

        $this->findTheSessionFirst($router);

        Livewire::component('trama-gallery-story', GalleryStory::class);
        Livewire::component(GalleryTable::NAME, GalleryTable::class);
        Livewire::component(TableBlockComponent::NAME, TableBlockComponent::class);
        Livewire::component(DisplayBlockComponent::NAME, DisplayBlockComponent::class);
        Livewire::component(FormBlockComponent::NAME, FormBlockComponent::class);
        Livewire::component(ActionsBlockComponent::NAME, ActionsBlockComponent::class);
        Livewire::component(PageOverComponent::NAME, PageOverComponent::class);
        Livewire::component(PageOverHost::NAME, PageOverHost::class);

        // A block that a middleware of its page sent elsewhere runs nothing the browser asked for.
        // The store is asked for when a call arrives, from the application that serves that request.
        on('call', static function (mixed $component, mixed $method, mixed $params, mixed $context, Closure $returnEarly): void {
            if (! $component instanceof BlockComponent) {
                return;
            }

            // Livewire asks a block for its skeleton while its page opens. Asked from the browser, it is not a method of the block.
            if ($method === 'placeholder') {
                throw new MethodNotFoundException('placeholder');
            }

            $store = app(DataStore::class);

            // A block that has not loaded yet is a skeleton: it is asked to load, and nothing else. Livewire marks it so.
            if ($method !== '__lazyLoad' && $store->get($component, 'isLazyLoadHydrating') === true) {
                throw new MethodNotFoundException(is_string($method) ? $method : '');
            }

            // What was asked of the block is noted for the record of this update: of several methods, the first.
            if (is_string($method) && ! $store->has($component, BlockComponent::ASKED)) {
                $store->set($component, BlockComponent::ASKED, new WhatWasAsked()->of($component, $method, is_array($params) ? $params : []));
            }

            if ($store->has($component, BlockComponent::STOPPED)) {
                $returnEarly();
            }
        });

        $router
            ->get('trama/assets/{file}', AssetController::class)
            ->where('file', '[A-Za-z0-9/_.-]+')
            ->name('trama.asset');
    }

    /**
     * The router sorts the middleware of a route by a list of priorities, and
     * would move one of that list, such as a throttle, ahead of a step that is
     * not in it. So the step that finds who is signed in is put in that list,
     * right after the session of Laravel, which it reads: nothing that can
     * know the session runs before it.
     */
    private function findTheSessionFirst(Router $router): void
    {
        if (in_array(FindsTheSession::class, $router->middlewarePriority, true)) {
            return;
        }

        $after = array_search(StartSession::class, array_values($router->middlewarePriority), true);

        array_splice($router->middlewarePriority, is_int($after) ? $after + 1 : count($router->middlewarePriority), 0, [FindsTheSession::class]);
    }
}
