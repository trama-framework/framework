<?php

declare(strict_types=1);

namespace App\Customers;

/**
 * The blocks of the page of a customer that have a name: the ones a submit
 * of that page may ask to reload.
 */
enum CustomerBlock
{
    case Details;
}
