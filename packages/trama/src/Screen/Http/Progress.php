<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Illuminate\Http\Request;

/**
 * How far one request got in the list of middleware of its page: the markers
 * it reached, and whether it arrived at what the list guards. It travels with
 * the request it is about, and is written anew each time the list is run.
 *
 * @internal
 */
final class Progress
{
    /** The name, among the attributes of a request, of its progress. */
    public const string ATTRIBUTE = 'trama.progress';

    /** @var list<int> */
    private array $reached = [];

    private bool $arrived = false;

    /** The progress of a request, or null when Trama follows none for it. */
    public static function of(Request $request): ?self
    {
        $progress = $request->attributes->get(self::ATTRIBUTE);

        return $progress instanceof self ? $progress : null;
    }

    /** A marker was reached: everything in front of it let the request through. */
    public function reached(int $marker): void
    {
        $this->reached[] = $marker;
    }

    /** @return list<int> */
    public function reachedMarkers(): array
    {
        return $this->reached;
    }

    /** Every middleware let the request through, and what the list guards started. */
    public function arrived(): void
    {
        $this->arrived = true;
    }

    public function hasArrived(): bool
    {
        return $this->arrived;
    }
}
