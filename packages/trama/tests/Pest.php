<?php

declare(strict_types=1);

use Trama\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Browser', 'Bench');
