<?php

declare(strict_types=1);

namespace App\GitHub\Activity;

use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * What the person has going on GitHub, counted by its search: there is one,
 * of whoever is signed in.
 */
final readonly class Activity implements Model
{
    /**
     * @param  int  $commitsInSevenDays  the commits the person wrote in the last seven days, in every repository
     */
    public function __construct(
        public string $id,
        public int $openPullRequests,
        public int $reviewsAskedOfMe,
        public int $commitsInSevenDays,
        public Meta $meta,
    ) {}
}
