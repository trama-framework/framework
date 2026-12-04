<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\Session;
use Trama\Screen\Auth\FormAuthenticator;

/** Sends whoever may do everything to one page, and everybody else to another, with a query. */
final class SplitAuthenticator extends FormAuthenticator
{
    protected function path(): string
    {
        return '/auth';
    }

    public function afterLoginPath(Session $session): string
    {
        return $session->hasScope('customers.delete') ? '/customers' : 'reports/groups?from=login&status=active';
    }
}
