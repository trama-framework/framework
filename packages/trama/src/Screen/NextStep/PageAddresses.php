<?php

declare(strict_types=1);

namespace Trama\Screen\NextStep;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Route;
use LogicException;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelPages;

/**
 * The address a step that opens a page leads to: the route the panel
 * registered for the page, found by its class, with the values the step
 * wrote, each under its name. The names written and the names the route has
 * between braces have to be the same set, and what differs is refused with
 * the names of the route.
 *
 * One of these is built for each drawing of a table: the route of a page is
 * looked for once, however many rows open it.
 *
 * @internal
 */
final class PageAddresses
{
    /** @var array<string, ?Route> the route of each page asked for, by its panel and its class */
    private array $routes = [];

    public function __construct(
        private readonly PanelPages $pages,
        private readonly UrlGenerator $url,
    ) {}

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  string  $writtenIn  where the step was written, as a refusal says it: "onRowClick() of [App\CustomerTable]"
     */
    public function of(string $panelClass, OpenInPage|OpenInModal|OpenInSlideOver $step, string $writtenIn): string
    {
        $pageClass = $step->pageClass;
        $route = $this->routes[$panelClass.'|'.$pageClass] ??= $this->pages->route($panelClass, $pageClass);

        if ($route === null) {
            throw new LogicException("{$writtenIn} opens [{$pageClass}], which the panel [{$panelClass}] registered in no route, so it has no address and no names. Add its route to a resource, or to pages() of the panel.");
        }

        $path = '/'.ltrim($route->uri(), '/');
        $names = array_values(array_filter($route->parameterNames(), is_string(...)));
        $known = $names === [] ? 'none' : implode(', ', $names);
        $written = array_keys($step->values);
        $unnamed = array_filter($written, is_int(...));

        if ($unnamed !== []) {
            throw new LogicException("{$writtenIn} gives [{$pageClass}] a value with no name. The route [{$path}] names: {$known}. Write each value by its name, as in openInPage(Page::class, name: \$value).");
        }

        if ($names === [] && $written !== []) {
            throw new LogicException("{$writtenIn} gives [{$pageClass}] the values [".implode(', ', $written)."], and the route [{$path}] has no name between braces. The route names: none. Take the values away, or write their names in the route.");
        }

        $missing = array_values(array_diff($names, $written));

        if ($missing !== []) {
            throw new LogicException("{$writtenIn} opens [{$pageClass}] without [".implode(', ', $missing)."]. The route [{$path}] names: {$known}. Write each value of the address by its name in openInPage().");
        }

        $tooMany = array_values(array_diff($written, $names));

        if ($tooMany !== []) {
            throw new LogicException("{$writtenIn} gives [{$pageClass}] [".implode(', ', $tooMany)."], which the route [{$path}] does not have. The route names: {$known}. Write only the names the route has between braces.");
        }

        foreach ($names as $name) {
            if ($step->values[$name] === '') {
                throw new LogicException("{$writtenIn} gives [{$pageClass}] an empty value for [{$name}], and an address has none. The route [{$path}] names: {$known}.");
            }
        }

        // From the root of the site, with no host: the address is written once for each cell of each row.
        return $this->url->toRoute($route, $step->values, false);
    }
}
