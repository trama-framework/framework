<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Trama\Data\Api\ConflictException;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\FormData;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Block\FormBlock;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Forms\FormBlockName;
use Trama\Tests\Fixtures\Layout\ConfiguredLayoutPage;
use Trama\Tests\Fixtures\Layout\FlatPage;
use Trama\Tests\Fixtures\Layout\LayoutPanel;
use Trama\Tests\Fixtures\Layout\OpenLayoutPanel;
use Trama\Tests\Fixtures\Pages\EventTable;

/*
 * The form block, on a page whose blocks each test writes, against the demo
 * API, whose records are put back after each test. What that API cannot be
 * made to answer is faked.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    // Nothing is faked: the calls go through to the demo API, and are counted.
    Http::fake(['*/nothing-is-faked' => Http::response()]);
});

afterEach(function (): void {
    Http::swap(new Factory);
    DemoApi::reset();
});

/**
 * A page with a display of the customer 2, named, and a form of its name and
 * its email, whose submit runs $save.
 *
 * @param  Closure(DataContext, NextStepFactory): mixed  $save
 */
function aPageThatEdits(Closure $save, ?Closure $fields = null): void
{
    config()->set('layout-blocks', static function (BlockFactory $block) use ($save, $fields): array {
        $customer = $block->record(CustomerSource::class, '2');

        return [
            $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [$display->text($customer?->name)->label('Shown name')])
                ->record($customer)
                ->name(FormBlockName::Details),
            $block->form($fields ?? fn (FieldFactory $field): array => [$field->text('name')->required(), $field->text('email')])
                ->record($customer)
                ->actions(fn (ActionFactory $action): array => [$action->cancel(), $action->submit('Save', $save)]),
            $block->table(EventTable::class),
        ];
    });
}

/** A page with one form that starts empty, whose submit runs $save. */
function aPageThatCreates(Closure $save): void
{
    config()->set('layout-blocks', static fn (BlockFactory $block): array => [
        $block->form(fn (FieldFactory $field): array => [$field->text('name')->required(), $field->text('email'), $field->checkbox('blocked'), $field->textarea('billingAddress.street')])
            ->actions(fn (ActionFactory $action): array => [$action->submit('Create', $save)]),
    ]);
}

/** The saving every test of an edit uses, unless it says its own. */
function savesTheCustomer(): Closure
{
    return static function (DataContext $context, NextStepFactory $nextStep): NextStep {
        $context->source(CustomerSource::class)->update($context);

        return $nextStep->doNothing()->reloadBlocks([FormBlockName::Details])->notify('Customer saved.');
    };
}

/** The state of the blocks of a page as the browser holds them, by the name of their component. */
function blockStatesOf(string $html, string $component): array
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found);

    return array_values(array_filter(
        array_map(static fn (string $snapshot): string => html_entity_decode($snapshot, ENT_QUOTES), $found[1]),
        static fn (string $snapshot): bool => json_decode($snapshot, true)['memo']['name'] === $component,
    ));
}

/** The form of the page of an edit, loaded with the blocks of its reference: its state, and what every block of them drew. */
function theLoadedForm(): array
{
    $loaded = loadTogether(waitingBlocksOf((string) test()->get('/layout/any')->assertOk()->getContent()))->assertOk()->json('components');
    $snapshots = array_column($loaded, 'snapshot');

    return [
        'form' => array_values(array_filter($snapshots, static fn (string $snapshot): bool => json_decode($snapshot, true)['memo']['name'] === 'trama-form-block'))[0],
        'display' => array_values(array_filter($snapshots, static fn (string $snapshot): bool => json_decode($snapshot, true)['memo']['name'] === 'trama-display-block'))[0],
        'html' => implode('', array_map(static fn (array $component): string => (string) ($component['effects']['html'] ?? ''), $loaded)),
    ];
}

/** A submit as the browser sends it: what was typed since the last answer, and the place of the button. */
function submitted(string $snapshot, array $typed, int $index = 0): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => $typed === [] ? (object) [] : $typed, 'calls' => [['method' => 'submit', 'params' => [$index]]]]],
    ], ['X-Livewire' => '1']);
}

/** What a block told the browser, by the name of each event. */
function told(TestResponse $response): array
{
    $told = [];

    foreach ($response->json('components.0.effects.dispatches') ?? [] as $event) {
        // What the plugins of the panel show for the update is not what the form said.
        if ($event['name'] !== 'trama-plugin-footer') {
            $told[$event['name']][] = $event['params'];
        }
    }

    return $told;
}

/** The values a form holds, as its state has them. */
function formDataOf(TestResponse|string $from): array
{
    // Livewire writes an array of its state as the array and a note of what it is.
    $plain = static function (mixed $value) use (&$plain): mixed {
        return is_array($value) && array_is_list($value) && count($value) === 2 && ($value[1]['s'] ?? null) === 'arr'
            ? array_map($plain, $value[0])
            : $value;
    };

    return $plain(json_decode($from instanceof TestResponse ? $from->json('components.0.snapshot') : $from, true)['data']['formData']);
}

it('draws a form with no record ready with its page, empty, with the buttons its page wrote', function (): void {
    aPageThatCreates(fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing());

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();

    expect(lazyBlocksOf($html))->toBe([])
        ->and(waitingBlocksOf($html))->toBe([])
        ->and($html)->toContain('class="trama-form"', 'id="form0-name"', 'wire:model="formData.name"', 'id="form0-billingAddress-street"', 'wire:model="formData.billingAddress.street"', '<textarea', 'type="checkbox"')
        ->and($html)->toContain('Name', 'Email', 'Blocked', 'Street', 'Create')
        ->and($html)->not->toContain('trama-form-cancel', 'trama-skeleton')
        ->and(formDataOf(blockStatesOf($html, 'trama-form-block')[0]))->toMatchArray(['name' => '', 'email' => '', 'blocked' => false]);
});

it('draws a form with a record as its skeleton, its fields disabled, and asks nothing until it is seen', function (): void {
    aPageThatEdits(savesTheCustomer());

    $html = (string) $this->get('/layout/any')->assertOk()->getContent();
    $form = explode('class="trama-form-block trama-skeleton"', $html)[1];

    expect(waitingBlocksOf($html))->toHaveCount(2)
        ->and($form)->toContain('aria-busy="true"', 'inert', 'disabled', 'Loading', 'Save', 'Cancel')
        ->and(callsTo('/customers/2'))->toBe(0);
});

it('loads a form with the blocks of its reference, its fields filled from the record read once', function (): void {
    aPageThatEdits(savesTheCustomer());

    $loaded = theLoadedForm();
    $customer = formDataOf($loaded['form']);

    expect($customer['name'])->not->toBe('')
        ->and($customer['email'])->toContain('@')
        ->and($loaded['html'])->toContain('Shown name', $customer['name'], 'trama-form-cancel', 'type="submit"')
        ->and($loaded['html'])->not->toContain('trama-skeleton')
        ->and(callsTo('/customers/2'))->toBe(1);
});

it('refuses, when the page opens, a form that makes no sense', function (Closure $form, string $message): void {
    config()->set('layout-blocks', static fn (BlockFactory $block): array => [$form($block)]);

    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/layout/any'))->toThrow(LogicException::class, $message);
})->with([
    'no actions' => [
        fn (BlockFactory $block): FormBlock => $block->form(fn (FieldFactory $field): array => [$field->text('name')]),
        'A form of the page ['.ConfiguredLayoutPage::class.'] has no actions(). A form draws no button of its own: write ->actions(fn (ActionFactory $action): array => [$action->submit(\'Save\', $this->save(...))]).',
    ],
    'no submit' => [
        fn (BlockFactory $block): FormBlock => $block->form(fn (FieldFactory $field): array => [$field->text('name')])->actions(fn (ActionFactory $action): array => [$action->cancel()]),
        'A form of the page ['.ConfiguredLayoutPage::class.'] has no submit. A form sends its values through a button that submits: add $action->submit(\'Save\', $this->save(...)) to its actions().',
    ],
    'no field' => [
        fn (BlockFactory $block): FormBlock => $block->form(fn (FieldFactory $field): array => []),
        'A form of the page ['.ConfiguredLayoutPage::class.'] has no field. A form has at least one: $field->text(\'name\').',
    ],
    'something that is not a field' => [
        fn (BlockFactory $block): FormBlock => $block->form(fn (FieldFactory $field): array => ['name']),
        'A form of the page ['.ConfiguredLayoutPage::class.'] holds a [string], which is not a field. A form holds the fields its function builds with the field factory, $field->text(\'name\'), and the tabs that hold them, $field->tabs([...]).',
    ],
    'two fields of one name' => [
        fn (BlockFactory $block): FormBlock => $block->form(fn (FieldFactory $field): array => [$field->text('name'), $field->textarea('name')]),
        'A form of the page ['.ConfiguredLayoutPage::class.'] has two fields named [name]. A field is bound to the property of the record with its name, so a name is of one field.',
    ],
    'something that is not an action' => [
        fn (BlockFactory $block): FormBlock => $block->form(fn (FieldFactory $field): array => [$field->text('name')])->actions(fn (ActionFactory $action): array => ['Save']),
        'A form of the page ['.ConfiguredLayoutPage::class.'] has among its actions a [string], which is not an action of a form. Its actions are built with the action factory: $action->submit(\'Save\', $this->save(...)) and $action->cancel().',
    ],
]);

it('refuses two blocks of one page with the same name', function (): void {
    config()->set('layout-blocks', static fn (BlockFactory $block): array => [
        $block->table(EventTable::class)->name(FormBlockName::Details),
        $block->section([$block->display(fn (DisplayFactory $display, ?Customer $customer): array => [])->record(CustomerSource::class, '2')->name(FormBlockName::Details)]),
    ]);

    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/layout/any'))
        ->toThrow(LogicException::class, 'The page ['.ConfiguredLayoutPage::class.'] has two blocks named [FormBlockName::Details]. A name tells one block of a page from the others: give each block a case of its own.');
});

it('refuses a field the record has no property for', function (): void {
    aPageThatEdits(savesTheCustomer(), fn (FieldFactory $field): array => [$field->text('nickname')]);

    $this->withoutExceptionHandling();

    expect(fn () => theLoadedForm())
        ->toThrow(LogicException::class, 'A form of the page ['.ConfiguredLayoutPage::class.'] has the field [nickname], and its record, a ['.Customer::class.'], has no property [nickname]. A field is bound to the property of the record with its name; a dot reaches a nested object: \'billingAddress.zipCode\'.');
});

it('binds a field to a nested property with a dot, a reference by its id and a yes or no as a checkbox', function (): void {
    aPageThatEdits(savesTheCustomer(), fn (FieldFactory $field): array => [
        $field->text('billingAddress.zipCode'),
        $field->select('group')->options(['1' => 'Retail', '2' => 'Wholesale', '3' => 'Workshop']),
        $field->checkbox('blocked'),
    ]);

    $customer = (new CustomerSource(apis()))->find(new DataContext(null), '2', new Criteria);

    expect(formDataOf(theLoadedForm()['form']))->toBe([
        'billingAddress' => ['zipCode' => $customer->billingAddress->zipCode],
        'group' => (string) $customer->group?->id,
        'blocked' => $customer->blocked,
    ]);
});

it('runs the presentation validation before anything is sent: a required field left empty is marked, and the method does not run', function (): void {
    $ran = false;
    aPageThatEdits(function (DataContext $context, NextStepFactory $nextStep) use (&$ran) {
        $ran = true;

        return $nextStep->doNothing();
    });

    $form = theLoadedForm()['form'];
    $before = count(Http::recorded()->all());

    $answer = submitted($form, ['formData.name' => '   '], 1)->assertOk();

    expect($ran)->toBeFalse()
        ->and($answer->json('components.0.effects.html'))->toContain('Fill in this field.', 'aria-invalid="true"', 'id="form1-name-error"')
        ->and(formDataOf($answer)['name'])->toBe('   ')
        ->and(told($answer))->toBe([])
        ->and(Http::recorded()->all())->toHaveCount($before);
});

it('hands the method the record of the form and the values of its fields, and nothing else the browser sent', function (): void {
    $seen = null;
    aPageThatEdits(function (DataContext $context, NextStepFactory $nextStep) use (&$seen) {
        $seen = $context;

        return $nextStep->doNothing();
    });

    submitted(theLoadedForm()['form'], ['formData.name' => 'Typed', 'formData.role' => 'admin', 'formData.email' => ['not', 'a', 'text']], 1)->assertOk();

    expect($seen->model)->toBeInstanceOf(Customer::class)
        ->and($seen->model->id)->toBe('2')
        ->and($seen->formData)->toBeInstanceOf(FormData::class)
        ->and($seen->formData->all())->toBe(['name' => 'Typed', 'email' => ''])
        ->and($seen->session?->user->email)->toBe('ana@example.com');
});

it('runs nothing for an action that is not a submit, or is not of the form', function (mixed $index): void {
    $ran = false;
    aPageThatEdits(function (DataContext $context, NextStepFactory $nextStep) use (&$ran) {
        $ran = true;

        return $nextStep->doNothing();
    });

    submitted(theLoadedForm()['form'], ['formData.name' => 'Typed'], $index)->assertOk();

    expect($ran)->toBeFalse();
})->with([0, 7, -1]);

it('saves through the source the method names, with the version of the record, and says which blocks reload and what to notify', function (): void {
    aPageThatEdits(savesTheCustomer());
    $loaded = theLoadedForm();

    $answer = submitted($loaded['form'], ['formData.name' => 'Renamed by the form'], 1)->assertOk();

    $put = array_values(array_filter(Http::recorded()->all(), static fn (array $call): bool => $call[0]->method() === 'PUT'));

    expect($put)->toHaveCount(1)
        ->and($put[0][0]->url())->toEndWith('/customers/2')
        ->and($put[0][0]->header('If-Match'))->toBe(['"1"'])
        ->and($put[0][0]->data())->toBe(['name' => 'Renamed by the form', 'email' => formDataOf($loaded['form'])['email']])
        // The display, by its name, and the form the submit came from.
        ->and(array_keys(told($answer)))->toEqualCanonicalizing(['trama-reload.0', 'trama-reload.1', 'trama-notify'])
        ->and(told($answer)['trama-notify'])->toBe([['text' => 'Customer saved.', 'kind' => 'success', 'code' => null, 'help' => null, 'details' => []]]);

    // The browser asks the two again, in one request: the record is read once, and both show what the API has now.
    $read = callsTo('/customers/2');

    $again = test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [
            ['snapshot' => $loaded['display'], 'updates' => (object) [], 'calls' => [['method' => '__dispatch', 'params' => ['trama-reload.0', []]]]],
            ['snapshot' => $answer->json('components.0.snapshot'), 'updates' => (object) [], 'calls' => [['method' => '__dispatch', 'params' => ['trama-reload.1', []]]]],
        ],
    ], ['X-Livewire' => '1'])->assertOk();

    expect($again->json('components.0.effects.html'))->toContain('Renamed by the form')
        ->and(formDataOf($again->json('components.1.snapshot'))['name'])->toBe('Renamed by the form')
        ->and(callsTo('/customers/2') - $read)->toBe(1);
});

it('sends the version of the record the person saw, and not the one the record has when the form is sent', function (): void {
    aPageThatEdits(savesTheCustomer());
    $loaded = theLoadedForm();

    expect(json_decode($loaded['form'], true)['data']['seenVersion'])->toBe('1');

    // Another person changes the customer while the form is open.
    $other = DemoApi::signIn(DemoApi::EVERYTHING);
    Http::withToken($other->token)->withHeaders(['If-Match' => '"1"'])->put(DemoApi::url().'/customers/2', ['name' => 'Changed by another person'])->throw();

    $answer = submitted($loaded['form'], ['formData.name' => 'Typed over a change'], 1)->assertOk();
    $put = array_values(array_filter(Http::recorded()->all(), static fn (array $call): bool => $call[0]->method() === 'PUT' && str_ends_with($call[0]->url(), '/customers/2') && $call[0]->header('Authorization') !== ['Bearer '.$other->token]));

    // The API refuses it with its own message, and what was typed is kept.
    expect($put[0][0]->header('If-Match'))->toBe(['"1"'])
        ->and(told($answer))->toBe(['trama-notify' => [['text' => 'This customer was changed by someone else. Reload it and try again.', 'kind' => 'error', 'code' => null, 'help' => null, 'details' => []]]])
        ->and(formDataOf($answer)['name'])->toBe('Typed over a change')
        ->and(json_decode($answer->json('components.0.snapshot'), true)['data']['seenVersion'])->toBe('1');
});

it('holds the new version after a save that succeeds and stays, and the next save writes over it', function (): void {
    aPageThatEdits(savesTheCustomer());
    $loaded = theLoadedForm();

    $answer = submitted($loaded['form'], ['formData.name' => 'First save'], 1)->assertOk();

    $reloaded = test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $answer->json('components.0.snapshot'), 'updates' => (object) [], 'calls' => [['method' => '__dispatch', 'params' => ['trama-reload.1', []]]]]],
    ], ['X-Livewire' => '1'])->assertOk();

    expect(json_decode($reloaded->json('components.0.snapshot'), true)['data']['seenVersion'])->toBe('2');

    $second = submitted($reloaded->json('components.0.snapshot'), ['formData.name' => 'Second save'], 1)->assertOk();
    $puts = array_values(array_filter(Http::recorded()->all(), static fn (array $call): bool => $call[0]->method() === 'PUT'));

    expect(array_map(static fn (array $call): array => $call[0]->header('If-Match'), $puts))->toBe([['"1"'], ['"2"']])
        ->and(told($second)['trama-notify'][0]['text'])->toBe('Customer saved.');
});

it('refuses a version of the record sent by the browser', function (): void {
    aPageThatEdits(savesTheCustomer());
    $loaded = theLoadedForm();

    $answer = test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $loaded['form'], 'updates' => ['seenVersion' => '7'], 'calls' => [['method' => 'submit', 'params' => [1]]]]],
    ], ['X-Livewire' => '1']);

    expect($answer->status())->not->toBe(200)
        ->and(array_filter(Http::recorded()->all(), static fn (array $call): bool => $call[0]->method() === 'PUT'))->toBe([]);
});

it('hands the method of a submit the record as it is now with the version the person saw, and changes nothing of the record read', function (): void {
    $seen = null;
    aPageThatEdits(function (DataContext $context, NextStepFactory $nextStep) use (&$seen) {
        $seen = $context->model;

        return $nextStep->doNothing();
    });
    $loaded = theLoadedForm();

    $other = DemoApi::signIn(DemoApi::EVERYTHING);
    Http::withToken($other->token)->put(DemoApi::url().'/customers/2', ['name' => 'Changed by another person'])->throw();

    submitted($loaded['form'], [], 1)->assertOk();

    expect($seen)->toBeInstanceOf(Customer::class)
        ->and($seen->name)->toBe('Changed by another person')
        ->and($seen->meta->version)->toBe('1')
        ->and($seen->meta->can('update'))->toBeTrue();
});

it('reloads only the form the submit came from when the step says nothing, and every block with reloadPage()', function (): void {
    aPageThatEdits(fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing());

    expect(told(submitted(theLoadedForm()['form'], [], 1)->assertOk()))->toBe(['trama-reload.1' => [[]]]);

    aPageThatEdits(fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing()->reloadPage());

    expect(told(submitted(theLoadedForm()['form'], [], 1)->assertOk()))->toBe(['trama-reload' => [[]]]);
});

it('empties a form with no record after a submit that stays', function (): void {
    aPageThatCreates(function (DataContext $context, NextStepFactory $nextStep) {
        $context->source(CustomerSource::class)->create($context);

        return $nextStep->doNothing()->notify('Customer created.');
    });

    $form = blockStatesOf((string) $this->get('/layout/any')->getContent(), 'trama-form-block')[0];
    $answer = submitted($form, ['formData.name' => 'A new customer', 'formData.email' => 'a.new.customer@example.com', 'formData.blocked' => true, 'formData.billingAddress.street' => "Rua Nova\n12"])->assertOk();

    $post = array_values(array_filter(Http::recorded()->all(), static fn (array $call): bool => $call[0]->method() === 'POST' && str_ends_with($call[0]->url(), '/customers')));

    expect($post)->toHaveCount(1)
        // The names of the form, as the API writes them.
        ->and($post[0][0]->data())->toBe(['name' => 'A new customer', 'email' => 'a.new.customer@example.com', 'blocked' => true, 'billing_address' => ['street' => "Rua Nova\n12"]])
        ->and($post[0][1]->status())->toBe(201)
        ->and(formDataOf($answer))->toBe(['name' => '', 'email' => '', 'blocked' => false, 'billingAddress' => ['street' => '']])
        ->and(told($answer))->toBe(['trama-notify' => [['text' => 'Customer created.', 'kind' => 'success', 'code' => null, 'help' => null, 'details' => []]]]);
});

it('marks each field with the message the API wrote, keeps what was typed, and notifies nothing', function (): void {
    aPageThatEdits(savesTheCustomer());

    $answer = submitted(theLoadedForm()['form'], ['formData.name' => 'Typed and kept', 'formData.email' => 'not an email'], 1)->assertOk();
    $html = $answer->json('components.0.effects.html');

    expect($html)->toContain('Enter a valid email address.', 'id="form1-email-error"', 'aria-describedby="form1-email-error"')
        ->and(substr_count($html, 'data-validation-error'))->toBe(1)
        ->and(formDataOf($answer))->toBe(['name' => 'Typed and kept', 'email' => 'not an email'])
        ->and(told($answer))->toBe([]);

    // The next submit starts clean: the message leaves with what caused it.
    $after = submitted($answer->json('components.0.snapshot'), ['formData.email' => 'typed.and.kept@example.com'], 1)->assertOk();

    expect((string) $after->json('components.0.effects.html'))->not->toContain('Enter a valid email address.')
        ->and(told($after))->toHaveKey('trama-notify');
});

it('puts in a notification the message of a field the form does not have, under the message of the API', function (): void {
    aPageThatEdits(savesTheCustomer());
    $form = theLoadedForm()['form'];

    Http::fake(fn (Request $request) => $request->method() === 'PUT'
        ? Http::response(['detail' => 'The submitted data is invalid.', 'errors' => ['name' => ['Too short.'], 'billing_address.zip_code' => ['Zip code not found.']]], 422)
        : null);

    $answer = submitted($form, ['formData.name' => 'X'], 1)->assertOk();

    expect($answer->json('components.0.effects.html'))->toContain('Too short.')->not->toContain('Zip code not found.')
        ->and(told($answer))->toBe(['trama-notify' => [['text' => 'The submitted data is invalid.', 'kind' => 'error', 'code' => null, 'help' => null, 'details' => ['Zip code not found.']]]])
        ->and(formDataOf($answer)['name'])->toBe('X');
});

it('notifies a refusal with the message of the API, stays, and keeps what was typed', function (int $status): void {
    aPageThatEdits(savesTheCustomer());
    $form = theLoadedForm()['form'];

    Http::fake(fn (Request $request) => $request->method() === 'PUT' ? Http::response(['detail' => 'The API said no.'], $status) : null);

    $answer = submitted($form, ['formData.name' => 'Typed and kept'], 1)->assertOk();

    expect(told($answer))->toBe(['trama-notify' => [['text' => 'The API said no.', 'kind' => 'error', 'code' => null, 'help' => null, 'details' => []]]])
        ->and(formDataOf($answer)['name'])->toBe('Typed and kept')
        ->and($answer->json('components.0.effects.redirect'))->toBeNull();
})->with([403, 404, 409]);

it('notifies anything else with a generic message and the code of the request, and never the message of the failure', function (Closure $fails): void {
    aPageThatEdits($fails());
    $form = theLoadedForm()['form'];

    Http::fake(fn (Request $request) => $request->method() === 'PUT' ? Http::response(['detail' => 'SQLSTATE[HY000]: General error'], 500) : null);

    $answer = submitted($form, ['formData.name' => 'Typed and kept'], 1)->assertOk();
    $notified = told($answer)['trama-notify'][0];

    expect($notified['text'])->toBe('Something went wrong.')
        ->and($notified['kind'])->toBe('error')
        ->and($notified['code'])->toMatch('/^[0-9a-f]{32}$/')
        ->and($notified['help'])->toBe('If you need help, quote the code')
        ->and(json_encode($answer->json()))->not->toContain('SQLSTATE', 'The loom jammed')
        ->and(formDataOf($answer)['name'])->toBe('Typed and kept');
})->with([
    'the API failed' => [fn () => savesTheCustomer()],
    'the method threw' => [fn () => fn () => throw new RuntimeException('The loom jammed.')],
]);

it('lets the method react to an error with a plain try and catch', function (): void {
    aPageThatEdits(function (DataContext $context, NextStepFactory $nextStep) {
        try {
            $context->source(CustomerSource::class)->update($context);
        } catch (ConflictException) {
            return $nextStep->back()->notify('Someone else changed this customer.');
        }

        return $nextStep->doNothing();
    });
    $form = theLoadedForm()['form'];

    Http::fake(fn (Request $request) => $request->method() === 'PUT' ? Http::response(['detail' => 'Changed meanwhile.'], 409) : null);

    expect(told(submitted($form, [], 1)->assertOk()))->toBe(['trama-leave' => [['back' => true, 'home' => '/layout', 'notification' => 'Someone else changed this customer.']]]);
});

it('leaves to a page of the panel with the notification the next page shows', function (): void {
    aPageThatEdits(fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->openInPage(FlatPage::class)->notify('Saved, and back to the list.'));

    expect(told(submitted(theLoadedForm()['form'], [], 1)->assertOk()))->toBe(['trama-leave' => [['url' => '/layout/flat', 'notification' => 'Saved, and back to the list.']]]);
});

it('refuses a step that reloads a name no block of the page has', function (): void {
    aPageThatEdits(fn (DataContext $context, NextStepFactory $nextStep) => $nextStep->doNothing()->reloadBlocks([FormBlockName::Notes]));
    $form = theLoadedForm()['form'];

    $this->withoutExceptionHandling();

    expect(fn () => submitted($form, [], 1))
        ->toThrow(LogicException::class, 'The submit [Save] of a form of the page ['.ConfiguredLayoutPage::class.'] reloads the block [FormBlockName::Notes], and the page has no block with that name. Its named blocks: FormBlockName::Details. A block is named with ->name(FormBlockName::Notes).');
});

it('refuses a method of a submit that answers no next step', function (): void {
    aPageThatEdits(fn (DataContext $context, NextStepFactory $nextStep) => 'saved');
    $form = theLoadedForm()['form'];

    $this->withoutExceptionHandling();

    expect(fn () => submitted($form, [], 1))
        ->toThrow(LogicException::class, 'The submit [Save] of a form of the page ['.ConfiguredLayoutPage::class.'] has a method that answered something that is not a next step: a string. It answers $nextStep->doNothing(), or another step of the factory of next steps.');
});

it('refuses the names of blocks written as texts', function (): void {
    expect(fn () => (new NextStepFactory)->doNothing()->reloadBlocks(['details']))
        ->toThrow(LogicException::class, 'reloadBlocks() takes the names of the blocks that reload, each a case of an enum of the project, and was given a string. A block is named with ->name(CustomerBlock::Details), and reloaded by that same case: never by a text.');
});

it('hands a source only in a method that acts', function (): void {
    expect(fn () => (new DataContext(null))->source(CustomerSource::class))
        ->toThrow(LogicException::class, '$context->source('.CustomerSource::class.'::class) was asked where no source is handed. A context hands a source in a method that acts, such as the method of a submit of a form. A block reads its records by naming its source: record() of a display or of a form, source() of a table.');
});

it('refuses a source over an API on a page where nobody is signed in, naming the page', function (): void {
    Route::middleware('web')->group(OpenLayoutPanel::routes());
    Route::getRoutes()->refreshNameLookups();

    aPageThatCreates(function (DataContext $context, NextStepFactory $nextStep) {
        $context->source(CustomerSource::class)->create($context);

        return $nextStep->doNothing();
    });

    $form = blockStatesOf((string) $this->get('/open-layout/any')->assertOk()->getContent(), 'trama-form-block')[0];

    $this->withoutExceptionHandling();

    expect(fn () => submitted($form, ['formData.name' => 'Nobody']))
        ->toThrow(LogicException::class, 'The page ['.ConfiguredLayoutPage::class.'] asks $context->source() for ['.CustomerSource::class.'], which talks to an API, and nobody is signed in there. Add RequireSession to the middleware of the route of the page, of its resource or of its panel.');
});
