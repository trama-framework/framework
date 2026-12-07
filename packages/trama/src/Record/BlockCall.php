<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * What was asked of a block when it was updated: the method that was called.
 * This class is abstract: a method Trama itself defines is a TramaMethodCall,
 * which also has its arguments, and any other method is a ProjectMethodCall,
 * which has its name only.
 */
abstract readonly class BlockCall
{
    /**
     * @param  string  $method  the name of the method that was called
     */
    public function __construct(public string $method) {}
}
