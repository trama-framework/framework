<?php

declare(strict_types=1);

/*
 * The documentation builds its Reference section from bin/reference.php. A
 * public method without a sentence stops that build, so it stops this check
 * first, where the method was written.
 */

it('describes everything that is public', function (): void {
    exec('php '.escapeshellarg(__DIR__.'/../../bin/reference.php').' 2>&1', $output, $status);

    expect($status)->toBe(0, implode("\n", $output));

    $reference = json_decode(implode("\n", $output), true, flags: JSON_THROW_ON_ERROR);
    $names = array_column($reference['classes'], 'name');

    expect($names)->toContain('Trama\Data\Source', 'Trama\Screen\Panel\Panel')
        ->not->toContain('Trama\Instantiator', 'Trama\Data\Names');
});
