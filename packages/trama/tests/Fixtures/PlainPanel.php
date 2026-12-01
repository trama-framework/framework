<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures;

use Trama\Screen\Panel\Panel;

/** A panel that declares only its address: every default of the framework. */
final class PlainPanel extends Panel
{
    public function path(): string
    {
        return '/admin';
    }
}
