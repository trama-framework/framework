<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\Apis;
use Trama\Data\Api\NotFoundException;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Meta;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;
use Trama\Data\PayloadException;
use Trama\Data\Ref;
use Trama\Data\SortDirection;
use Trama\Data\Source;
use Trama\Data\SourceException;
use Trama\Instantiator;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Data\Group;
use Trama\Tests\Fixtures\Data\GroupSource;
use Trama\Tests\Fixtures\Data\OrderItem;
use Trama\Tests\Fixtures\Data\OrderItemSource;

/*
 * Sources against the demo API that runs next to the tests.
 */

function apis(string $email = DemoApi::EVERYTHING): Apis
{
    return new Apis(app(Instantiator::class), app(Factory::class), app(Translator::class), DemoApi::signIn($email), aRecording(), CustomerSource::class);
}

it('finds one record as a model', function (): void {
    $customer = (new CustomerSource(apis()))->find(new DataContext(null), '1', new Criteria);

    expect($customer)->toBeInstanceOf(Customer::class)
        ->and($customer->id)->toBe('1')
        ->and($customer->name)->toBe('Ada Lovelace')
        ->and($customer->blocked)->toBeFalse()
        ->and($customer->billingAddress->zipCode)->toBe('1000-100')
        ->and($customer->group)->toEqual(new Ref('1', 'Retail'))
        ->and($customer->createdAt->format('Y-m-d H:i'))->toBe('2026-01-01 09:00')
        ->and($customer->meta->version)->toBe('1')
        ->and($customer->meta->can('update'))->toBeTrue();
});

it('lists a page of models, with the pagination and what the person may do', function (): void {
    $customers = (new CustomerSource(apis()))->list(new DataContext(null), new Criteria(page: 3, pageSize: 25));

    expect($customers->items)->toHaveCount(14)->each->toBeInstanceOf(Customer::class)
        ->and($customers->pagination?->total)->toBe(64)
        ->and($customers->pagination?->totalPages)->toBe(3)
        ->and($customers->can('create'))->toBeTrue()
        ->and($customers->can('export'))->toBeFalse();
});

it('says what a person with fewer scopes may do', function (): void {
    $source = new CustomerSource(apis(DemoApi::READ_ONLY));

    expect($source->list(new DataContext(null), new Criteria)->can('create'))->toBeFalse()
        ->and($source->find(new DataContext(null), '1', new Criteria)->meta->can('update'))->toBeFalse();
});

it('sends the filters and the order under the names the API uses', function (): void {
    $customers = (new CustomerSource(apis()))->list(new DataContext(null), new Criteria(
        filters: ['blocked' => true],
        orderBy: 'createdAt',
        orderDir: SortDirection::Descending,
    ));

    $moments = array_map(fn (Customer $customer): string => $customer->createdAt->format('c'), $customers->items);
    $sorted = $moments;
    rsort($sorted);

    expect($customers->pagination?->total)->toBe(7)
        ->and($moments)->toBe($sorted)
        ->and(array_map(fn (Customer $customer): bool => $customer->blocked, $customers->items))->each->toBeTrue();
});

it('lists what is not cut in pages as a collection without pagination', function (): void {
    $groups = (new GroupSource(apis()))->list(new DataContext(null), new Criteria);

    expect($groups->pagination)->toBeNull()
        ->and(array_map(fn (Group $group): string => $group->label, $groups->items))->toBe(['Retail', 'Wholesale', 'Workshop']);
});

it('reaches nested records through their parent', function (): void {
    $order = new Group('3', 'An order, as far as a path is concerned', new Meta);
    $source = new OrderItemSource(apis());

    $items = $source->list(new DataContext(null, parentModel: $order), new Criteria);
    $first = $source->find(new DataContext(null, parentModel: $order), $items->items[0]->id, new Criteria);

    expect($items->items)->toHaveCount(3)->each->toBeInstanceOf(OrderItem::class)
        ->and($first)->toEqual($items->items[0])
        ->and($first->unitPrice)->toMatch('/^\d+\.\d{2}$/')
        ->and($first->meta->version)->toBeNull();
});

it('throws what the API answered when a record does not exist', function (): void {
    expect(fn () => (new CustomerSource(apis()))->find(new DataContext(null), '9999', new Criteria))
        ->toThrow(NotFoundException::class, 'This customer does not exist.');
});

it('says what to write when a source has no path', function (): void {
    $source = new class(apis()) extends ApiSource
    {
        protected function toModel(Payload $payload): Group
        {
            return new Group($payload->string('id'), '', $payload->meta());
        }
    };

    expect(fn () => $source->list(new DataContext(null), new Criteria))
        ->toThrow(SourceException::class, 'has no path. Define path() or override list().')
        ->and(fn () => $source->find(new DataContext(null), '1', new Criteria))
        ->toThrow(SourceException::class, 'has no path. Define path() or override find().');
});

it('names the attribute when the API does not answer what the model needs', function (): void {
    $source = new class(apis()) extends ApiSource
    {
        protected function path(DataContext $context, ?Criteria $criteria): ?string
        {
            return '/customers';
        }

        protected function toModel(Payload $payload): Group
        {
            return new Group($payload->string('id'), $payload->nested('billingAddress')->string('country'), $payload->meta());
        }
    };

    expect(fn () => $source->find(new DataContext(null), '1', new Criteria))
        ->toThrow(PayloadException::class, 'The attribute [billingAddress.country] is missing from the payload.');
});

it('leaves the names alone when a source says so', function (): void {
    $source = new class(apis()) extends ApiSource
    {
        protected function path(DataContext $context, ?Criteria $criteria): ?string
        {
            return '/customers';
        }

        protected function config(ApiConfig $config): ApiConfig
        {
            $config->model->withoutSnakeCase();

            return $config;
        }

        protected function toModel(Payload $payload): Group
        {
            return new Group($payload->string('id'), $payload->nested('billing_address')->string('zip_code'), $payload->meta());
        }
    };

    expect($source->find(new DataContext(null), '1', new Criteria)->label)->toBe('1000-100');
});

it('sends the cursor on, with the names of the API', function (): void {
    $apis = apis();

    Http::fake(['*' => Http::response(['items' => [], '_meta' => ['pagination' => ['next_cursor' => null, 'page_size' => 10]]])]);

    (new CustomerSource($apis))->list(new DataContext(null), new Criteria(orderBy: 'createdAt', cursor: 'after-10'));

    Http::assertSent(fn (Request $request): bool => $request['cursor'] === 'after-10'
        && $request['order_by'] === 'created_at'
        && ! isset($request['page']));
});

it('can be a source of records that come from no API', function (): void {
    /** @extends Source<Group> */
    $source = new class extends Source
    {
        public function list(DataContext $context, Criteria $criteria): ModelCollection
        {
            return new ModelCollection([$this->find($context, '1', $criteria)], null, []);
        }

        public function find(DataContext $context, string $id, Criteria $criteria): Group
        {
            return new Group($id, 'Wholesale', new Meta(null, []));
        }
    };

    expect($source->list(new DataContext(null), new Criteria)->items[0]->label)->toBe('Wholesale');
});
