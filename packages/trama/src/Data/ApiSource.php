<?php

declare(strict_types=1);

namespace Trama\Data;

use ReflectionClass;
use Trama\Data\Api\Api;
use Trama\Data\Api\ApiContract;
use Trama\Data\Api\ApiList;
use Trama\Data\Api\ApiRecord;
use Trama\Data\Api\Apis;
use Trama\Data\Api\TramaApiContract;

/**
 * A source whose records come from an API. It is the source nearly every
 * project writes.
 *
 * It writes path(), the address of its records, and toModel(), which builds a
 * model from what the API answered. The operations below work from those two.
 * Anything else is changed by overriding a method: there are no hooks.
 *
 * @template T of Model
 *
 * @extends Source<T>
 */
abstract class ApiSource extends Source
{
    /**
     * The tool this source talks to its API with, built from the contract of
     * that API.
     */
    protected Api $api {
        get => $this->apis->of($this->apiContract());
    }

    public function __construct(private readonly Apis $apis) {}

    /**
     * Builds a model from what the API answered for one record. The names in
     * the payload are the ones the model uses.
     *
     * @return T
     */
    abstract protected function toModel(Payload $payload): Model;

    /**
     * The address of the records, such as "/customers". For records nested in
     * another one, it is written with the parent: "/orders/{$context->parentModel->id}/items".
     *
     * @param  DataContext<Model>  $context
     */
    protected function path(DataContext $context): ?string
    {
        return null;
    }

    /**
     * The contract of the API this source talks to.
     *
     * @return class-string<ApiContract>
     */
    protected function apiContract(): string
    {
        return TramaApiContract::class;
    }

    /**
     * Whether names are translated between the camelCase of the project and
     * the snake_case of the API, on the way out and on the way in.
     */
    protected function autoConvertToSnakeCase(): bool
    {
        return true;
    }

    /**
     * The contract of the API a source class talks to, with no source built:
     * a source is built for somebody signed in, and its contract is known
     * before anybody is. apiContract() reads nothing of the source.
     *
     * @internal Read by a table, where its configuration is checked.
     *
     * @param  class-string<self<Model>>  $sourceClass
     * @return class-string<ApiContract>
     */
    final public static function contractOf(string $sourceClass): string
    {
        return new ReflectionClass($sourceClass)->newInstanceWithoutConstructor()->apiContract();
    }

    /**
     * The most records the API of this source answers in one page, as its
     * contract says.
     *
     * @internal Read by a select that takes its options from this source.
     */
    final public function largestPageSize(): int
    {
        return $this->api->largestPageSize();
    }

    /**
     * A page of records, filtered and sorted as the criteria ask.
     *
     * @return ModelCollection<T>
     */
    public function list(Criteria $criteria): ModelCollection
    {
        $path = $this->path($this->context($criteria)) ?? throw SourceException::hasNoPath(static::class, 'list');

        return $this->collectionFrom($this->api->getPaginated($path, $this->withTheNamesOfTheApi($criteria)));
    }

    /**
     * One record. The criteria carry the parent, when the record is nested.
     *
     * @return T
     */
    public function find(string $id, Criteria $criteria): Model
    {
        $path = $this->path($this->context($criteria)) ?? throw SourceException::hasNoPath(static::class, 'find');

        return $this->modelFrom($this->api->getOne($path.'/'.rawurlencode($id)));
    }

    /**
     * The model of a record the Api tool answered.
     *
     * @return T
     */
    protected function modelFrom(ApiRecord $record): Model
    {
        return $this->toModel(new Payload(
            $this->autoConvertToSnakeCase() ? Names::keysToCamelCase($record->attributes) : $record->attributes,
            new Meta($record->version, $record->can),
        ));
    }

    /**
     * The collection of a list the Api tool answered.
     *
     * @return ModelCollection<T>
     */
    protected function collectionFrom(ApiList $list): ModelCollection
    {
        return new ModelCollection(
            array_map($this->modelFrom(...), $list->items),
            $list->pagination,
            $list->can,
        );
    }

    /**
     * @return DataContext<Model>
     */
    private function context(Criteria $criteria): DataContext
    {
        return new DataContext($this->apis->session, parentModel: $criteria->parentModel);
    }

    /** The filters and the order of the criteria, under the names the API uses. */
    private function withTheNamesOfTheApi(Criteria $criteria): Criteria
    {
        if (! $this->autoConvertToSnakeCase()) {
            return $criteria;
        }

        $filters = [];

        foreach ($criteria->filters as $name => $value) {
            $filters[Names::toSnakeCase($name)] = $value;
        }

        return new Criteria(
            $filters,
            $criteria->orderBy === null ? null : Names::toSnakeCase($criteria->orderBy),
            $criteria->orderDir,
            $criteria->page,
            $criteria->pageSize,
            $criteria->parentModel,
            $criteria->cursor,
        );
    }
}
