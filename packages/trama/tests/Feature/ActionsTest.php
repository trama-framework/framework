<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Trama\Data\DataContext;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Action\ConfirmationFactory;
use Trama\Screen\Action\LinkAction;
use Trama\Screen\Action\ModelAction;
use Trama\Screen\Action\UsedAction;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInSlideOver;
use Trama\Screen\NextStep\PageAddresses;
use Trama\Screen\Page\PageOver;
use Trama\Screen\Table\ServerCall;
use Trama\Tests\Fixtures\Actions\ActionsPanel;
use Trama\Tests\Fixtures\Actions\BlockAction;
use Trama\Tests\Fixtures\Actions\OneCustomerPage;
use Trama\Tests\Fixtures\Actions\UnblockAction;
use Trama\Tests\Fixtures\Data\DemoApi;

/*
 * Actions: in the rows of a table and in a block of actions of a page, each
 * judged for its record when it is drawn and again when it runs; their modal;
 * the step they answer; and a page opened over another. Against the demo
 * API, whose records are put back after each test.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ActionsPanel::routes());
    Route::getRoutes()->refreshNameLookups();

    test()->post('/actions/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    // Nothing is faked: the calls go through to the demo API, and are recorded.
    Http::fake(['*/nothing-is-faked' => Http::response()]);
});

afterEach(function (): void {
    config()->set('actions-blocks', null);
    config()->set('actions-of-a-row', null);
    Http::swap(new Factory);
    DemoApi::reset();
});

/** A call to a method of a block, as the browser sends it, with what was typed. */
function onTheBlock(string $snapshot, string $method, array $arguments = [], array $typed = []): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => $typed === [] ? (object) [] : $typed, 'calls' => [['method' => $method, 'params' => $arguments]]]],
    ], ['X-Livewire' => '1']);
}

/** The table of the page of actions, loaded as the browser loads it. */
function theLoadedTable(): TestResponse
{
    return load(lazyBlocksOf((string) test()->get('/actions/any')->assertOk()->getContent())[0])->assertOk();
}

/** The buttons drawn at the end of the row of one customer. */
function actionsOfTheRow(string $html, string $id): array
{
    preg_match('/<tr class="fi-ta-row[^"]*" wire:key="row-'.$id.'">(.*?)<\/tr>/s', $html, $row);
    preg_match_all('/<button type="button" class="fi-btn fi-size-sm trama-action" wire:click="([^"]+)"><span>([^<]+)<\/span>/', $row[1] ?? '', $buttons, PREG_SET_ORDER);

    return array_map(static fn (array $button): array => [html_entity_decode($button[2]), html_entity_decode($button[1], ENT_QUOTES)], $buttons);
}

/** The writes sent to the API, by method and path. */
function writesSent(): array
{
    return array_values(array_map(
        static fn (array $call): string => $call[0]->method().' '.parse_url($call[0]->url(), PHP_URL_PATH),
        array_filter(Http::recorded()->all(), static fn (array $call): bool => $call[0]->method() !== 'GET'),
    ));
}

/** What a block told the browser, by the name of each event, leaving out what the plugins show. */
function toldBy(TestResponse $response): array
{
    $told = [];

    foreach ($response->json('components.0.effects.dispatches') ?? [] as $event) {
        $told[$event['name']][] = $event['params'];
    }

    return $told;
}

it('draws at the end of each row the actions visible for it, by its id and their names, under a column a screen reader names', function (): void {
    $html = (string) theLoadedTable()->json('components.0.effects.html');

    expect(actionsOfTheRow($html, '2'))->toBe([['Block', 'startAction("2", "BlockAction")']])
        ->and(actionsOfTheRow($html, '9'))->toBe([['Unblock', 'startAction("9", "UnblockAction")']])
        ->and($html)->toContain('<span class="fi-sr-only">Actions</span>', 'trama-ta-actions-cell');
});

it('puts the actions of a row that opens a page inside the cell, above the link of the row, which leads to the page and opens it over the list', function (): void {
    $html = (string) theLoadedTable()->json('components.0.effects.html');

    preg_match('/<tr class="fi-ta-row[^"]*" wire:key="row-2">(.*?)<\/tr>/s', $html, $row);
    $cells = explode('<td', $row[1]);
    $last = end($cells);

    expect($last)->toMatch('#<div class="fi-ta-col"><div class="trama-actions"><button[^>]*>.*</div></div><a class="trama-ta-row-link" href="/actions/customers/2" tabindex="-1" aria-hidden="true"></a>#s')
        ->and($cells[1])->toMatch('#<a class="trama-ta-row-link" href="/actions/customers/2" aria-labelledby="trama-row-\d+" data-trama-over="[^"]+"></a>#');
});

it('runs at the click an action with no field and no confirmation, and the table draws again with what is visible now', function (): void {
    $answer = onTheBlock(theLoadedTable()->json('components.0.snapshot'), 'startAction', ['9', 'UnblockAction'])->assertOk();

    expect(writesSent())->toBe(['POST /customers/9/unblock'])
        ->and(toldBy($answer)['trama-notify'][0]['text'])->toBe('Customer unblocked.')
        ->and(actionsOfTheRow((string) $answer->json('components.0.effects.html'), '9'))->toBe([['Block', 'startAction("9", "BlockAction")']])
        ->and(json_decode($answer->json('components.0.snapshot'), true)['data']['acting'])->toBeNull();
});

it('opens the modal of an action with fields and a confirmation, asks for a required field left empty, sends nothing, and keeps what was typed', function (): void {
    $opened = onTheBlock(theLoadedTable()->json('components.0.snapshot'), 'startAction', ['2', 'BlockAction'])->assertOk();
    $html = (string) $opened->json('components.0.effects.html');

    expect(json_decode($opened->json('components.0.snapshot'), true)['data']['acting'])->toBe([['id' => '2', 'name' => 'BlockAction'], ['s' => 'arr']])
        ->and($html)->toContain('<dialog', 'Block this customer?', 'They will not be able to sign in.', 'id="action0-reason"', 'wire:model="actionData.reason"', 'trama-action-confirm', 'trama-action-cancel')
        ->and(writesSent())->toBe([]);

    $empty = onTheBlock($opened->json('components.0.snapshot'), 'confirmAction', [], ['actionData.reason' => '   '])->assertOk();

    expect((string) $empty->json('components.0.effects.html'))->toContain('Fill in this field.', 'aria-invalid="true"')
        ->and(writesSent())->toBe([]);

    $sent = onTheBlock($empty->json('components.0.snapshot'), 'confirmAction', [], ['actionData.reason' => 'Asked to'])->assertOk();
    $post = array_values(array_filter(Http::recorded()->all(), static fn (array $call): bool => $call[0]->method() === 'POST'));

    expect(writesSent())->toBe(['POST /customers/2/block'])
        ->and($post[0][0]->data())->toBe(['reason' => 'Asked to'])
        ->and(toldBy($sent)['trama-notify'][0]['text'])->toBe('Customer blocked.')
        ->and((string) $sent->json('components.0.effects.html'))->not->toContain('<dialog')
        ->and(actionsOfTheRow((string) $sent->json('components.0.effects.html'), '2'))->toBe([['Unblock', 'startAction("2", "UnblockAction")']]);
});

it('closes the modal and sends nothing', function (): void {
    $opened = onTheBlock(theLoadedTable()->json('components.0.snapshot'), 'startAction', ['2', 'BlockAction'])->assertOk();
    $closed = onTheBlock($opened->json('components.0.snapshot'), 'closeAction', [], ['actionData.reason' => 'Never sent'])->assertOk();

    expect((string) $closed->json('components.0.effects.html'))->not->toContain('<dialog')
        ->and(json_decode($closed->json('components.0.snapshot'), true)['data']['acting'])->toBeNull()
        ->and(writesSent())->toBe([]);
});

it('marks the field of the modal with the message the API wrote, keeps the modal and what was typed, and tells a refusal with the message of the API', function (int $status, array $error, string $where): void {
    $opened = onTheBlock(theLoadedTable()->json('components.0.snapshot'), 'startAction', ['2', 'BlockAction'])->assertOk();

    Http::fake(fn (Request $request) => $request->method() === 'POST' ? Http::response($error, $status) : null);

    $answer = onTheBlock($opened->json('components.0.snapshot'), 'confirmAction', [], ['actionData.reason' => 'Typed and kept'])->assertOk();
    $html = (string) $answer->json('components.0.effects.html');

    expect($html)->toContain('<dialog')
        ->and(json_decode($answer->json('components.0.snapshot'), true)['data']['actionData'])->toBe([['reason' => 'Typed and kept'], ['s' => 'arr']]);

    if ($where === 'field') {
        expect($html)->toContain('Write at least ten letters.')->and(toldBy($answer))->not->toHaveKey('trama-notify');
    } else {
        expect(toldBy($answer)['trama-notify'])->toBe([['text' => 'The API said no.', 'kind' => 'error', 'code' => null, 'help' => null, 'details' => []]]);
    }
})->with([
    'a validation' => [422, ['detail' => 'The submitted data is invalid.', 'errors' => ['reason' => ['Write at least ten letters.']]], 'field'],
    'a refusal' => [403, ['detail' => 'The API said no.'], 'notification'],
    'a conflict' => [409, ['detail' => 'The API said no.'], 'notification'],
]);

it('runs nothing for an action that is not visible for its record now, nor one the place does not have, and says so', function (mixed $id, mixed $name): void {
    $answer = onTheBlock(theLoadedTable()->json('components.0.snapshot'), 'startAction', [$id, $name])->assertOk();

    expect(writesSent())->toBe([])
        ->and(json_decode($answer->json('components.0.snapshot'), true)['data']['acting'])->toBeNull();

    if (is_string($id) && is_string($name)) {
        expect(toldBy($answer)['trama-notify'])->toBe([['text' => 'This action is not available any more.', 'kind' => 'error', 'code' => null, 'help' => null, 'details' => []]]);
    }
})->with([
    'visible for another record' => ['2', 'UnblockAction'],
    'not of the place' => ['2', 'DeleteAction'],
    'named by its class' => ['2', BlockAction::class],
    'not a text' => [2, 'BlockAction'],
    'a list' => ['2', ['BlockAction']],
]);

it('judges an action again when it is confirmed: one that stopped being visible meanwhile runs nothing', function (): void {
    $opened = onTheBlock(theLoadedTable()->json('components.0.snapshot'), 'startAction', ['2', 'BlockAction'])->assertOk();

    // Another person blocks the customer while the modal is open.
    $other = DemoApi::signIn(DemoApi::EVERYTHING);
    Http::withToken($other->token)->post(DemoApi::url().'/customers/2/block')->throw();

    $answer = onTheBlock($opened->json('components.0.snapshot'), 'confirmAction', [], ['actionData.reason' => 'Too late'])->assertOk();

    expect(array_filter(writesSent(), static fn (string $write): bool => $write === 'POST /customers/2/block'))->toHaveCount(1)
        ->and(toldBy($answer)['trama-notify'][0]['text'])->toBe('This action is not available any more.')
        ->and((string) $answer->json('components.0.effects.html'))->not->toContain('<dialog');
});

it('refuses the action being asked when the browser sends another', function (): void {
    $opened = onTheBlock(theLoadedTable()->json('components.0.snapshot'), 'startAction', ['2', 'BlockAction'])->assertOk();

    $answer = onTheBlock($opened->json('components.0.snapshot'), 'confirmAction', [], ['acting' => ['id' => '9', 'name' => 'UnblockAction']]);

    expect($answer->status())->not->toBe(200)->and(writesSent())->toBe([]);
});

it('takes the step of the place, with the notification of the action when that step says none', function (): void {
    config()->set('actions-of-a-row', static fn (ActionFactory $action): array => [
        $action->use(UnblockAction::class)->nextStep(static fn (DataContext $context, NextStepFactory $nextStep): NextStep => $nextStep->openInSlideOver(OneCustomerPage::class, id: $context->model->id ?? '')),
    ]);

    $answer = onTheBlock(theLoadedTable()->json('components.0.snapshot'), 'startAction', ['9', 'UnblockAction'])->assertOk();
    $told = toldBy($answer);

    expect($told['trama-notify'][0]['text'])->toBe('Customer unblocked.')
        ->and(app(PageOver::class)->open($told['trama-open-over'][0]['over'], ActionsPanel::class))->toBe(['page' => OneCustomerPage::class, 'values' => ['id' => '9'], 'slideOver' => true, 'opener' => 0, 'address' => '/actions/customers/9']);

    config()->set('actions-of-a-row', static fn (ActionFactory $action): array => [
        $action->use(UnblockAction::class)->nextStep(static fn (DataContext $context, NextStepFactory $nextStep): NextStep => $nextStep->doNothing()->notify('Said by the place.')),
    ]);

    // Another customer that starts blocked.
    $answer = onTheBlock(theLoadedTable()->json('components.0.snapshot'), 'startAction', ['18', 'UnblockAction'])->assertOk();

    expect(array_column(toldBy($answer)['trama-notify'], 'text'))->toBe(['Said by the place.']);
});

it('refuses, with what to write, a list of actions that makes no sense', function (Closure $actions, string $message): void {
    config()->set('actions-of-a-row', $actions);

    $this->withoutExceptionHandling();

    expect(fn () => theLoadedTable())->toThrow(LogicException::class, $message);
})->with([
    'a submit of a form' => [static fn (ActionFactory $action): array => [$action->submit('Save', static fn (): null => null)], 'The rows of [Trama\Tests\Fixtures\Actions\BlockableTable], in rowActions(), holds a [Trama\Screen\Action\SubmitAction], which is not an action of a row or of a block of actions. They are built with the action factory: $action->use(BlockCustomerAction::class) and $action->link(...). A submit and a cancel are buttons of a form.'],
    'a class that is not an action' => [static fn (ActionFactory $action): array => [$action->use(OneCustomerPage::class)], 'The rows of [Trama\Tests\Fixtures\Actions\BlockableTable], in rowActions(), uses [Trama\Tests\Fixtures\Actions\OneCustomerPage], which is not an action. An action class extends ModelAction: final class BlockCustomerAction extends ModelAction.'],
    'the same action twice' => [static fn (ActionFactory $action): array => [$action->use(BlockAction::class), $action->use(BlockAction::class)], 'The rows of [Trama\Tests\Fixtures\Actions\BlockableTable], in rowActions(), uses the action [BlockAction] twice. An action is run by its name, so a list has each action once.'],
    'a link with a value its route does not have' => [static fn (ActionFactory $action): array => [$action->link('Open', OneCustomerPage::class, code: '2')], 'The link [Open] of the rows of [Trama\Tests\Fixtures\Actions\BlockableTable], in rowActions(), opens [Trama\Tests\Fixtures\Actions\OneCustomerPage] without [id]. The route [/actions/customers/{id}] names: id. Write each value of the address by its name in openInPage().'],
]);

it('draws a link of a row with the address of its page', function (): void {
    config()->set('actions-of-a-row', static fn (ActionFactory $action, DataContext $context): array => [$action->link('Open', OneCustomerPage::class, id: $context->model->id ?? '')]);

    expect((string) theLoadedTable()->json('components.0.effects.html'))->toContain('<a class="fi-btn fi-size-sm trama-action trama-action-link" href="/actions/customers/2"><span>Open</span></a>');
});

it('draws a block of actions with its record, an action there when it is visible, and draws it again after an action, with the blocks the step names', function (): void {
    $html = (string) test()->get('/actions/customers/2')->assertOk()->getContent();
    $loaded = loadTogether(waitingBlocksOf($html))->assertOk()->json('components');
    $actions = array_values(array_filter($loaded, static fn (array $component): bool => json_decode($component['snapshot'], true)['memo']['name'] === 'trama-actions-block'))[0];

    expect($html)->toContain('trama-actions-block trama-skeleton', 'trama-action-placeholder')
        ->and($actions['effects']['html'])->toContain('startAction(&quot;2&quot;, &quot;BlockAction&quot;)')
        ->and($actions['effects']['html'])->not->toContain('UnblockAction');

    $opened = onTheBlock($actions['snapshot'], 'startAction', ['2', 'BlockAction'])->assertOk();
    $sent = onTheBlock($opened->json('components.0.snapshot'), 'confirmAction', [], ['actionData.reason' => 'On the page'])->assertOk();

    // The block of actions draws again, in a request of its own, and shows what is visible then.
    expect(array_keys(toldBy($sent)))->toEqualCanonicalizing(['trama-reload.1', 'trama-notify'])
        ->and(writesSent())->toBe(['POST /customers/2/block']);

    $again = onTheBlock($sent->json('components.0.snapshot'), '__dispatch', ['trama-reload.1', []])->assertOk();

    expect((string) $again->json('components.0.effects.html'))->toContain('UnblockAction')->not->toContain('BlockAction&quot;)');
});

it('refuses, before the page is drawn, what a block of actions answers that is not a list, and an action in a block with no record', function (Closure $actions, string $message): void {
    config()->set('actions-blocks', static fn (BlockFactory $block): array => [$block->actions($actions)]);

    $this->withoutExceptionHandling();

    expect(fn () => test()->get('/actions/any'))->toThrow(LogicException::class, $message);
})->with([
    'not a list' => [static fn (): string => 'Block', 'The block of actions of the page [Trama\Tests\Fixtures\Actions\ActionsPage] answered something that is not a list of actions. It returns [$action->use(BlockCustomerAction::class), $action->link(\'Orders\', OrderListPage::class, customer: $id)].'],
    'an action with no record' => [static fn (ActionFactory $action): array => [$action->use(BlockAction::class)], 'The block of actions of the page [Trama\Tests\Fixtures\Actions\ActionsPage] uses the action [Trama\Tests\Fixtures\Actions\BlockAction], and has no record for it to act on. Write ->record($customer) on the block, with a reference of the block factory: $customer = $block->record(SourceClass::class, $id).'],
]);

it('opens a page over the list only by what the server signed for this panel', function (mixed $over): void {
    $html = (string) test()->get('/actions/any')->assertOk()->getContent();
    $host = array_values(array_filter(
        array_map(static fn (string $snapshot): string => html_entity_decode($snapshot, ENT_QUOTES), (preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found) ? $found[1] : [])),
        static fn (string $snapshot): bool => json_decode($snapshot, true)['memo']['name'] === 'trama-page-over-host',
    ))[0];

    $answer = onTheBlock($host, 'open', [$over])->assertOk();

    expect(json_decode($answer->json('components.0.snapshot'), true)['data']['opened'])->toBe('')
        ->and((string) $answer->json('components.0.effects.html'))->not->toContain('trama-over');
})->with([
    'a page named by the browser' => [OneCustomerPage::class],
    'a signature changed' => [fn () => substr(app(PageOver::class)->sign(ActionsPanel::class, new OpenInSlideOver(OneCustomerPage::class, ['id' => '2']), 0, 'a test', app(PageAddresses::class)), 0, -1).'0'],
    'signed with another key' => [fn () => ($payload = base64_encode((string) json_encode(['panel' => ActionsPanel::class, 'page' => OneCustomerPage::class, 'values' => ['id' => '2'], 'slideOver' => false, 'opener' => 0, 'address' => '/actions/customers/2']))).'.'.hash_hmac('sha256', 'trama-page-over|'.$payload, 'not-the-key-of-the-application')],
    'not a text' => [['page' => OneCustomerPage::class]],
]);

it('opens the page over the list with its title, its head and its blocks, each of the layer over it, and reloads the table that opened it after a save inside it', function (): void {
    $html = (string) test()->get('/actions/any')->assertOk()->getContent();
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found);
    $host = array_values(array_filter(array_map(static fn (string $snapshot): string => html_entity_decode($snapshot, ENT_QUOTES), $found[1]), static fn (string $snapshot): bool => json_decode($snapshot, true)['memo']['name'] === 'trama-page-over-host'))[0];

    preg_match('/data-trama-over="([^"]+)"/', (string) theLoadedTable()->json('components.0.effects.html'), $signed);
    $opened = onTheBlock($host, 'open', [html_entity_decode($signed[1], ENT_QUOTES)])->assertOk();
    $drawn = (string) $opened->json('components.0.effects.html');

    // The first row is the customer 1.
    expect($drawn)->toContain('<dialog', 'trama-over-slide', 'Customer 1', 'href="/actions/customers/1"', 'Open as a page')
        ->and(waitingBlocksOf($drawn))->toHaveCount(3);

    $blocks = loadTogether(waitingBlocksOf($drawn))->assertOk()->json('components');
    $form = array_values(array_filter($blocks, static fn (array $component): bool => json_decode($component['snapshot'], true)['memo']['name'] === 'trama-form-block'))[0];
    $state = json_decode($form['snapshot'], true)['data'];

    expect([$state['layer'], $state['opener']])->toBe(['over', 0])
        ->and($form['effects']['html'])->toContain('id="over-form2-name"');

    $saved = test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $form['snapshot'], 'updates' => ['formData.name' => 'Saved over the list'], 'calls' => [['method' => 'submit', 'params' => [0]]]]],
    ], ['X-Livewire' => '1'])->assertOk();

    // The form, on its own layer, and the table under it that opened the page.
    expect(array_keys(toldBy($saved)))->toEqualCanonicalizing(['trama-reload-over.2', 'trama-reload.0', 'trama-notify']);

    $closed = onTheBlock($opened->json('components.0.snapshot'), 'close')->assertOk();

    expect((string) $closed->json('components.0.effects.html'))->not->toContain('trama-over');
});

it('gives an action the defaults of its parent: visible, asking nothing, with no field and no icon', function (): void {
    $action = new class extends ModelAction
    {
        public function label(DataContext $context): string
        {
            return 'Acme';
        }

        public function submit(DataContext $context, NextStepFactory $nextStep): NextStep
        {
            return $nextStep->doNothing();
        }
    };

    expect($action->visible(new DataContext(null)))->toBeTrue()
        ->and($action->confirmation(new ConfirmationFactory, new DataContext(null)))->toBeNull()
        ->and($action->fields(new FieldFactory, new DataContext(null)))->toBe([])
        ->and($action->icon(new DataContext(null)))->toBeNull();
});

it('writes a call of the server with each of its arguments as text', function (): void {
    expect((string) (new ServerCall('startAction', '2', 'Block"Action'))->writeClickAttribute())->toBe('wire:click="startAction(&quot;2&quot;, &quot;Block\\u0022Action&quot;)"')
        ->and((string) (new ServerCall('clearFilters'))->writeClickAttribute())->toBe('wire:click="clearFilters()"');
});

it('builds an action of a place and a link, and the step of the place replaces nothing until it is written', function (): void {
    $factory = new ActionFactory;
    $used = $factory->use(BlockAction::class);

    expect($used)->toBeInstanceOf(UsedAction::class)
        ->and($used->nextStep)->toBeNull()
        ->and($used->nextStep(static fn (DataContext $context, NextStepFactory $nextStep): NextStep => $nextStep->back())->nextStep)->toBeInstanceOf(Closure::class)
        ->and($factory->link('Orders', OneCustomerPage::class, id: '2'))->toEqual(new LinkAction('Orders', OneCustomerPage::class, ['id' => '2']));
});
