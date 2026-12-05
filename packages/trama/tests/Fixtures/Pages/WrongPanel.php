<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Closure;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;

/**
 * A panel written wrong in one way, chosen by the test: what it declares is
 * handed to it, to see how the framework refuses it.
 */
final class WrongPanel extends Panel
{
    /**
     * @param  list<class-string>  $resources
     * @param  ?Closure(RouteFactory): array<mixed>  $pages
     * @param  ?Closure(MenuFactory): array<mixed>  $menu
     * @param  list<string>  $middleware
     * @param  list<class-string>  $plugins
     */
    public function __construct(
        private readonly array $resources = [],
        private readonly ?Closure $pages = null,
        private readonly ?Closure $menu = null,
        private readonly bool $login = true,
        private readonly array $middleware = [],
        private readonly array $plugins = [],
    ) {}

    public function path(): string
    {
        return '/wrong';
    }

    public function authenticator(): ?string
    {
        return $this->login ? DemoAuthenticator::class : null;
    }

    public function middleware(): array
    {
        return $this->middleware;
    }

    public function plugins(): array
    {
        return $this->plugins;
    }

    public function resources(): array
    {
        return $this->resources;
    }

    public function pages(RouteFactory $route): array
    {
        return $this->pages === null ? [] : ($this->pages)($route);
    }

    public function menu(MenuFactory $menu): array
    {
        return $this->menu === null ? [] : ($this->menu)($menu);
    }
}
