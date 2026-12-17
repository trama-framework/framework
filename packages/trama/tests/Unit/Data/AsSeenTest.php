<?php

declare(strict_types=1);

use Trama\Data\AsSeen;
use Trama\Data\Meta;
use Trama\Data\Model;

final class AsSeenSpool implements Model
{
    public string $label {
        get => "{$this->name} ({$this->length} m)";
    }

    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $length,
        public readonly Meta $meta,
    ) {}
}

it('copies a record with the version the person saw, its computed properties reading the copy, and leaves the record as it was', function (): void {
    $now = new AsSeenSpool('7', 'Acme spool', 40, new Meta('5', ['update' => true]));

    $seen = new AsSeen()->of($now, '3');

    expect($seen)->not->toBe($now)
        ->and($seen->meta->version)->toBe('3')
        ->and($seen->meta->can('update'))->toBeTrue()
        ->and([$seen->id, $seen->name, $seen->length, $seen->label])->toBe(['7', 'Acme spool', 40, 'Acme spool (40 m)'])
        ->and($now->meta->version)->toBe('5');
});

it('answers the record itself when the version is the one it has', function (): void {
    $now = new AsSeenSpool('7', 'Acme spool', 40, new Meta('5'));

    expect(new AsSeen()->of($now, '5'))->toBe($now);
});

it('copies a record with no version the person saw: the write then sends none', function (): void {
    $seen = new AsSeen()->of(new AsSeenSpool('7', 'Acme spool', 40, new Meta('5')), null);

    expect($seen->meta->version)->toBeNull();
});
