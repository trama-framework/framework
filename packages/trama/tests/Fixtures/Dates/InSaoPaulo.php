<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Dates;

/**
 * An application whose time zone is the one of São Paulo: the test bench
 * gives it to PHP when the application starts, as Laravel does with the one
 * of config('app.timezone').
 */
trait InSaoPaulo
{
    protected function getApplicationTimezone($app): string
    {
        return 'America/Sao_Paulo';
    }
}
