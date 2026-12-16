<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Data;

use DateTimeImmutable;
use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Data\Ref;

/**
 * An order with a value of each type a column reads, and computed
 * properties: a number that is derived, a text that is formatted, and a
 * count of the related models it holds.
 */
final class Order implements Model
{
    /**
     * @param  list<OrderItem>  $items
     */
    public function __construct(
        public readonly string $id,
        public readonly string $number,
        public readonly float $total,
        public readonly bool $paid,
        public readonly ?DateTimeImmutable $dueDate,
        public readonly DateTimeImmutable $createdAt,
        public readonly ?Ref $customer,
        public readonly array $items,
        public readonly Meta $meta,
    ) {}

    public float $totalWithTax {
        get => $this->total * 1.5;
    }

    public string $totalText {
        get => number_format($this->total, 2);
    }

    public int $itemCount {
        get => count($this->items);
    }
}
