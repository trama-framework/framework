<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures;

use Trama\Screen\Panel\Panel;

final class BrandedPanel extends Panel
{
    public function path(): string
    {
        return '/back-office/acme';
    }

    public function name(): string
    {
        return 'Acme';
    }

    public function theme(): string
    {
        return BrandedTheme::class;
    }
}
