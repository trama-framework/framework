<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Record\RequestRecord;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Display\DisplayFactory;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Layout\OpenLayoutPanel;
use Trama\Tests\Fixtures\Layout\RefusingSource;
use Trama\Tests\Fixtures\Pages\EventTable;

/*
 * When the API a block reads fails, that block alone fails: it says so in its
 * place, with a button to try again, and the other blocks of the page draw.
 * The person reads the message the API wrote when it tells them what
 * happened; otherwise a generic one, with the code of the request to quote to
 * support. Never the technical message. Against the demo API, with the events
 * made to fail.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());
    Route::middleware('web')->group(OpenLayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/** @return array{message: string, help: ?string} what a failed block says, or nothing when no block failed */
function failureDrawn(string $html): ?array
{
    if (! preg_match('#class="trama-block-failed" role="alert"[^>]*>(.*?)</footer>#s', $html, $block) || ! preg_match('#<h2 class="fi-empty-state-heading">(.*?)</h2>#s', $block[1], $message)) {
        return null;
    }

    $help = preg_match('#<p class="fi-empty-state-description">(.*?)</p>#s', $block[1], $found) ? html_entity_decode(strip_tags($found[1]), ENT_QUOTES) : null;

    return ['message' => html_entity_decode($message[1], ENT_QUOTES), 'help' => $help];
}

/** The code of the request a page answered, as its record has it. */
function traceIdOfTheLastRecord(): string
{
    /** @var list<RequestRecord> $records */
    $records = config('footers');

    return end($records)->traceId;
}

it('fails the middle block alone: the other two draw, and it says what happened in its place, with a button to try again', function (Closure $answer, string $message, bool $withCode): void {
    Http::fake(['*/events*' => $answer]);
    config()->set('footers', []);

    $html = (string) $this->get('/layout/three')->assertOk()->getContent();
    $failure = failureDrawn($html);

    expect(valuesDrawn($html))->toBe([
        'First' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-default', 'Ada Lovelace'],
        'Second' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-default', 'Alan Turing'],
    ])
        ->and(substr_count($html, 'class="trama-block-failed"'))->toBe(1)
        ->and($failure['message'] ?? null)->toBe($message)
        ->and($failure['help'] ?? null)->toBe($withCode ? 'If you need help, quote the code '.traceIdOfTheLastRecord().'.' : null)
        ->and($html)->toContain('wire:click="$refresh"', 'Try again')
        // The technical message of the API is never shown.
        ->not->toContain('Database exploded', 'cURL error');

    // In its place: after the first block, before the second.
    expect(strpos($html, 'Ada Lovelace'))->toBeLessThan(strpos($html, 'trama-block-failed'))
        ->and(strpos($html, 'trama-block-failed'))->toBeLessThan(strpos($html, 'Alan Turing'));
})->with([
    'a 500' => [fn () => Http::response(['title' => 'Database exploded'], 500), 'Something went wrong.', true],
    'a 404' => [fn () => Http::response(['title' => 'These events are gone.'], 404), 'These events are gone.', false],
    'no answer' => [fn () => throw new ConnectionException('cURL error 7: Failed to connect'), 'Something went wrong.', true],
]);

it('shows the message the API wrote for a refusal it explains, and the generic one with the code for a status nobody expects', function (int $status, string $message, bool $withCode): void {
    Http::fake(['*/events*' => Http::response(['title' => 'What the API wrote.'], $status)]);
    config()->set('footers', []);

    $html = (string) $this->get('/layout/three')->assertOk()->getContent();

    expect(failureDrawn($html))->toBe([
        'message' => $message,
        'help' => $withCode ? 'If you need help, quote the code '.traceIdOfTheLastRecord().'.' : null,
    ]);
})->with([
    'forbidden' => [403, 'What the API wrote.', false],
    'not found' => [404, 'What the API wrote.', false],
    'a conflict' => [409, 'What the API wrote.', false],
    'a validation' => [422, 'What the API wrote.', false],
    'a status of its own' => [418, 'Something went wrong.', true],
    'too many requests, for long' => [429, 'Something went wrong.', true],
    'unavailable, after trying again' => [503, 'Something went wrong.', true],
]);

it('asks again for that block alone when the person tries again, and draws it once the API answers', function (): void {
    $answers = [
        Http::response(['title' => 'Database exploded'], 500),
        Http::response(['items' => [['id' => 'e1', 'description' => 'Came back', 'customer' => ['id' => '1', 'label' => 'Ada Lovelace']]], '_meta' => ['pagination' => ['next_cursor' => null, 'previous_cursor' => null, 'page_size' => 10]]]),
    ];
    Http::fake(['*/events*' => function () use (&$answers) {
        return array_shift($answers);
    }]);

    $html = (string) $this->get('/layout/three')->assertOk()->getContent();
    $table = snapshotsOf($html)[1];

    $paths = pathsAskedFromHere();
    $again = (string) onTheTable($table, '$refresh')->json('components.0.effects.html');

    expect($paths->getArrayCopy())->toBe(['/events'])
        ->and(failureDrawn($again))->toBeNull()
        ->and($again)->toContain('Came back');
});

it('stays failed, with the button, when trying again fails again', function (): void {
    Http::fake(['*/events*' => Http::response(['title' => 'Database exploded'], 500)]);

    $table = snapshotsOf((string) $this->get('/layout/three')->getContent())[1];

    $again = (string) onTheTable($table, '$refresh')->json('components.0.effects.html');

    expect(failureDrawn($again)['message'] ?? null)->toBe('Something went wrong.')
        ->and($again)->toContain('wire:click="$refresh"');
});

it('fails a block alone too when it loads after its page', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->value('First', $customer->name)])->record(CustomerSource::class, '1')->withPage(),
        $block->table(EventTable::class),
    ]);
    Http::fake(['*/events*' => Http::response(['title' => 'Database exploded'], 500)]);

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();
    $loaded = (string) load(lazyBlocksOf($html)[0])->json('components.0.effects.html');

    expect(valuesDrawn($html))->toHaveKey('First')
        ->and(failureDrawn($loaded)['message'] ?? null)->toBe('Something went wrong.')
        ->and($loaded)->toContain('wire:click="$refresh"');
});

it('sends the person to sign in when the API refuses the token: that is not a failure of the block', function (): void {
    Http::fake(['*/events*' => Http::response(['title' => 'Unauthenticated'], 401)]);

    $this->get('/layout/three')->assertRedirect();

    expect(session()->has(PanelSessions::key('layout')))->toBeFalse();
});

it('lets a refused token go up when nobody is signed in: there is no session to end, and it is not a failure of the block', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => [$display->value('Name', $customer->name)])->record(RefusingSource::class, '1')->withPage(),
    ]);

    try {
        $this->withoutExceptionHandling()->get('/open-layout/any');
    } catch (Throwable $thrown) {
        while ($thrown->getPrevious() !== null && ! $thrown instanceof UnauthenticatedException) {
            $thrown = $thrown->getPrevious();
        }
    }

    expect($thrown ?? null)->toBeInstanceOf(UnauthenticatedException::class);
});

it('lets an error that did not come from an API go up: it is a defect of the project', function (): void {
    config()->set('layout-blocks', static fn ($block): array => [
        $block->display(fn (DisplayFactory $display, Customer $customer): array => throw new RuntimeException('A defect of the project.'))->record(CustomerSource::class, '1')->withPage(),
    ]);

    try {
        $this->withoutExceptionHandling()->get('/layout/any');
    } catch (Throwable $thrown) {
        while ($thrown->getPrevious() !== null && ! $thrown instanceof RuntimeException) {
            $thrown = $thrown->getPrevious();
        }
    }

    expect($thrown ?? null)->toBeInstanceOf(RuntimeException::class)
        ->and(($thrown ?? null)?->getMessage())->toBe('A defect of the project.');
});
