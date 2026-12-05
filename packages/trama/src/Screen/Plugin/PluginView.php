<?php

declare(strict_types=1);

namespace Trama\Screen\Plugin;

/**
 * Something a plugin draws: the name of a view and the one object of data
 * that view receives, as $data.
 */
final readonly class PluginView
{
    /**
     * @param  string  $view  the name of the view, as Laravel takes it: "acme::support.footer"
     * @param  object  $data  what the view receives as $data, prepared before: the view decides nothing
     */
    public function __construct(
        public string $view,
        public object $data,
    ) {}
}
