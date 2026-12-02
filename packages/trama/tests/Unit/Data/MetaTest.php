<?php

declare(strict_types=1);

use Trama\Data\Meta;

it('answers what the API said a person may do', function (): void {
    $meta = new Meta('7', ['update' => true, 'delete' => false]);

    expect($meta->version)->toBe('7')
        ->and($meta->can('update'))->toBeTrue()
        ->and($meta->can('delete'))->toBeFalse();
});

it('does not allow what the API did not mention', function (): void {
    expect((new Meta)->can('update'))->toBeFalse();
});
