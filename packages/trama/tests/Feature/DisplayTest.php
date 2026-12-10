<?php

declare(strict_types=1);

use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Record\RequestRecord;
use Trama\Screen\Auth\PanelSessions;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Displays\CustomerCardPage;
use Trama\Tests\Fixtures\Displays\DisplaysPanel;
use Trama\Tests\Fixtures\Displays\MixedPage;
use Trama\Tests\Fixtures\Displays\NoRecordPage;
use Trama\Tests\Fixtures\Displays\NotValuesPage;

/*
 * A display: the values of one record, each with its label above it, the
 * record read through a source with the session of the block. No page has a
 * record of its own yet, so every display says its own with record(). Against
 * the demo API: customer 1 is Ada Lovelace, of Lisbon, in the group Retail.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(DisplaysPanel::routes());

    test()->post('/displays/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

/**
 * The path of every call to the API from here on.
 *
 * @return ArrayObject<int, string>
 */
function pathsAskedFromHere(): ArrayObject
{
    /** @var ArrayObject<int, string> $paths */
    $paths = new ArrayObject;

    Event::listen(function (RequestSending $event) use ($paths): void {
        $paths[] = (string) parse_url($event->request->url(), PHP_URL_PATH);
    });

    return $paths;
}

/**
 * The values a page draws, as label => the classes and the text of its value.
 *
 * @return array<string, array{string, string}>
 */
function valuesDrawn(string $html): array
{
    preg_match_all('#<dt class="trama-display-label">(.*?)</dt>\s*<dd class="trama-display-text ([^"]*)">(.*?)</dd>#s', $html, $found, PREG_SET_ORDER);

    $values = [];

    foreach ($found as [, $label, $classes, $text]) {
        $values[html_entity_decode($label, ENT_QUOTES)] = [$classes, html_entity_decode(strip_tags($text), ENT_QUOTES)];
    }

    return $values;
}

it('shows the values of the record its source finds, each with its label, and hands the function the record its source answers', function (): void {
    $paths = pathsAskedFromHere();
    $html = (string) $this->get('/displays/card')->assertOk()->getContent();

    expect($paths->getArrayCopy())->toBe(['/customers/1'])
        ->and(config('display-record'))->toBeInstanceOf(Customer::class)
        ->and(valuesDrawn($html))->toBe([
            'Name' => ['trama-display-size-large trama-display-weight-bold trama-display-color-default', 'Ada Lovelace'],
            'Email' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-default', 'ada.lovelace@example.com'],
            'City' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-default', 'Lisbon'],
            'Group' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-primary', 'Retail'],
            'Status' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-success', 'Active'],
            'Customer since' => ['trama-display-size-small trama-display-weight-normal trama-display-color-muted', valuesDrawn($html)['Customer since'][1]],
        ])
        ->and(valuesDrawn($html)['Customer since'][1])->toMatch('/^[A-Z][a-z]{2} \d{4}$/')
        // A block of its own, as any block.
        ->and($html)->toContain('wire:snapshot', 'trama-display-block');
});

it('keeps the label of a value that is missing, null or empty, and shows a short dash with words for a screen reader', function (): void {
    $html = (string) $this->get('/displays/missing')->assertOk()->getContent();

    expect(valuesDrawn($html))->toBe([
        'Phone' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-muted', '-None'],
        'Notes' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-muted', '-None'],
        'Id' => ['trama-display-size-medium trama-display-weight-normal trama-display-color-default', '2'],
    ])
        ->and($html)->toContain('<span aria-hidden="true">-</span><span class="fi-sr-only">None</span>');
});

it('refuses a display with no record() when the page opens, naming the page, and asks no API', function (): void {
    $paths = pathsAskedFromHere();
    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/displays/no-record'))->toThrow(LogicException::class, 'The page ['.NoRecordPage::class.'] has a display with no record(). A page has no record of its own yet: write ->record(SourceClass::class, $id) on the display, to say which record it shows.')
        ->and($paths->getArrayCopy())->toBe([]);
});

it('refuses a display whose function answers something that is not a list of values, naming the page', function (): void {
    try {
        $this->withoutExceptionHandling()->get('/displays/not-values');
    } catch (Throwable $thrown) {
        while ($thrown->getPrevious() !== null && ! $thrown instanceof LogicException) {
            $thrown = $thrown->getPrevious();
        }
    }

    expect($thrown ?? null)->toBeInstanceOf(LogicException::class)
        ->and(($thrown ?? null)?->getMessage())->toBe('A display of the page ['.NotValuesPage::class.'] answered something that is not a list of values. Its function returns [$display->value(...), ...], laid out, when it wants, in $block->columns([...]) and $block->section(\'Title\', [...]).');
});

it('takes no name in the address of the page: the tables around it keep theirs', function (): void {
    $html = (string) $this->get('/displays/mixed?page=2')->assertOk()->getContent();

    // The first table is the first, with plain names; the second, after the display, has its prefix.
    expect($html)->toContain('data-trama-table-address=""', 'data-trama-table-address="event_"', 'Showing 26 to 50')
        ->and(valuesDrawn($html)['Name'][1])->not->toBe('-')
        ->and(MixedPage::class)->toBeString();
});

it('is in the record of the page as any block, with its call to the API', function (): void {
    config()->set('footers', []);

    $html = (string) $this->get('/displays/card')->assertOk()->getContent();

    /** @var list<RequestRecord> $records */
    $records = config('footers');
    $record = end($records);

    expect(array_map(static fn ($call): array => [$call->source, $call->path, $call->status], $record->apiCalls))->toBe([[CustomerSource::class, '/customers/1', 200]])
        ->and($record->blocks)->toHaveCount(1)
        ->and($record->blocks[0]->block)->toBe(CustomerCardPage::class.'::display(0)')
        ->and($record->blocks[0]->apiCalls[0]->path)->toBe('/customers/1')
        ->and($html)->toContain('CustomerCardPage::display(0)', 'GET /customers/1 200');
});

it('is guarded as its page is: a person the page refuses is never shown it, and nothing is asked', function (): void {
    test()->post('/displays/logout')->assertRedirect();
    test()->post('/displays/login', ['email' => 'rui@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $paths = pathsAskedFromHere();

    $this->get('/displays/guarded')->assertForbidden();

    expect(array_filter($paths->getArrayCopy(), static fn (string $path): bool => str_starts_with($path, '/customers')))->toBe([]);
});

it('fails alone when the API does not find its record: it shows the message the API wrote, in its place', function (): void {
    Http::fake(['*/customers/*' => Http::response(['title' => 'This customer does not exist.'], 404)]);

    $html = (string) $this->get('/displays/card')->assertOk()->getContent();

    expect($html)->toContain('<h2 class="fi-empty-state-heading">This customer does not exist.</h2>', 'wire:click="$refresh"')
        ->and(valuesDrawn($html))->toBe([]);
});

it('sends the person to sign in when the API refuses the token while the record is read', function (): void {
    Http::fake(['*/customers/*' => Http::response(['title' => 'Unauthenticated'], 401)]);

    $this->get('/displays/card')->assertRedirect();

    expect(session()->has(PanelSessions::key('displays')))->toBeFalse();
});
