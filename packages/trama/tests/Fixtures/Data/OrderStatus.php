<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
}
