<?php

declare(strict_types=1);

// The data core does not know the screen layer.
arch('the data core does not use the screen layer')
    ->expect('Trama\Data')
    ->not->toUse('Trama\Screen');

arch('the data core does not use Livewire')
    ->expect('Trama\Data')
    ->not->toUse('Livewire');

arch('the data core does not use the inherited code')
    ->expect('Trama\Data')
    ->not->toUse('Trama\Inherited');

// The record of a request is read by the data core and by the screen layer, and knows neither the screen nor Livewire.
arch('the record of a request does not use the screen layer')
    ->expect('Trama\Record')
    ->not->toUse('Trama\Screen');

arch('the record of a request does not use Livewire')
    ->expect('Trama\Record')
    ->not->toUse('Livewire');

// A panel never touches a database, and neither does the framework.
arch('nothing uses the database layer of Laravel')
    ->expect('Trama')
    ->not->toUse('Illuminate\Database');

// The inherited code keeps the conventions it came with (inherited/README.md).
arch('every file of Trama declares strict types')
    ->expect('Trama')
    ->toUseStrictTypes()
    ->ignoring('Trama\Inherited');

arch('nothing is left behind for debugging')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
