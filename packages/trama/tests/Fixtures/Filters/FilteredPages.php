<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Data\DataContext;
use Trama\Screen\Page\Page;

/** One table with filters on a page. This class is abstract: each page below says which table. */
abstract class FilteredPages extends Page
{
    public function title(DataContext $context): string
    {
        return 'Customers';
    }
}
