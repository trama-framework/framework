<?php

declare(strict_types=1);

namespace Trama;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Trama\Inherited\Support\SupportServiceProvider;
use Trama\Screen\Assets\AssetFiles;
use Trama\Screen\Gallery\GalleryStory;
use Trama\Screen\Http\AssetController;

final class TramaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(SupportServiceProvider::class);

        $this->app->singleton(AssetFiles::class, fn (): AssetFiles => new AssetFiles(
            url: $this->app->make(UrlGenerator::class),
            directory: __DIR__.'/../dist',
        ));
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
