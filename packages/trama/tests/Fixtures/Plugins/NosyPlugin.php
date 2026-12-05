<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Data\Session;
use Trama\Screen\Plugin\Plugin;

/** A plugin written wrong: it asks for who is signed in when it is built. */
final class NosyPlugin extends Plugin
{
    public function __construct(public readonly ?Session $session = null) {}
}
