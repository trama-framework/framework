<?php

declare(strict_types=1);

namespace Trama\Screen\Plugin;

use Trama\Record\RequestRecord;

/**
 * A part of a panel delivered by a package. This class is abstract: a plugin
 * extends it, and a panel names the plugin in plugins().
 *
 * Each thing a plugin can add is a method here, with an empty default. A
 * plugin is built by the container and may ask for services in its
 * constructor, never for the session: who is signed in is in the record.
 */
abstract class Plugin
{
    /**
     * What the plugin shows at the foot of the page for one request of the
     * panel. It is called once for the opening of a page and once for each
     * update of a block, and Trama puts what it returns at the foot of the
     * page: the ones of the block updates after the one of the page, as they
     * arrive. The default is nothing.
     */
    public function footer(RequestRecord $record): ?PluginView
    {
        return null;
    }

    /**
     * What the plugin shows at the foot of the sidebar when a page opens,
     * under the menu. It is called once for a page that has a sidebar, with
     * the same record footer() receives for the opening of that page, and
     * never for the update of a block: the sidebar is not drawn again. Trama
     * puts what each plugin returns one under the other, in the order of
     * plugins(), and keeps it in view while the menu scrolls. The default is
     * nothing.
     */
    public function sidebarFooter(RequestRecord $record): ?PluginView
    {
        return null;
    }
}
