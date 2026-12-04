<?php

declare(strict_types=1);

namespace Trama\Screen\Resource;

use Trama\Screen\Page\Page;

/**
 * Builds the routes of a resource, and of the pages of a panel that belong
 * to no resource.
 */
final readonly class RouteFactory
{
    /**
     * An address that opens a page. It is written under the address of the
     * panel: "/customers" in a panel at "/admin" is "/admin/customers".
     *
     * @param  class-string<Page>  $pageClass
     */
    public function page(string $path, string $pageClass): PageRoute
    {
        return new PageRoute($path, $pageClass);
    }
}
