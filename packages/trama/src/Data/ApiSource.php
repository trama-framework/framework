<?php

declare(strict_types=1);

namespace Trama\Data;

use Closure;
use ReflectionClass;
use Trama\Data\Api\Api;
use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\ApiConfigs;
use Trama\Data\Api\ApiContract;
use Trama\Data\Api\ApiError;
use Trama\Data\Api\ApiList;
use Trama\Data\Api\ApiRecord;
use Trama\Data\Api\Apis;
use Trama\Data\Api\TramaApiContract;
use Trama\Data\Api\ValidationException;

/**
 * A source whose records come from an API. It is the source nearly every
 * project writes.
 *
 * It writes path(), the address of its records, and toModel(), which builds a
 * model from what the API answered. The operations below, the ones that read
 * and the ones that write, work from those two.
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
        get => $this->apis->of($this->apiContract(), $this->config(...));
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
     * A list hands it its criteria, so a filter named in
     * $config->request->url->filtersInPath() can be read here with
     * $criteria?->filter('owner'); one record, read with find(), hands null.
     *
     * @param  DataContext<Model>  $context  the context list() or find() was handed: the one of the page or of the block that asks
     * @param  ?Criteria  $criteria  the criteria of a list, as they were asked, or null when one record is read
     */
    protected function path(DataContext $context, ?Criteria $criteria): ?string
    {
        return null;
    }

    /**
     * The choices of this source: it receives what its contract filled, and
     * changes what its endpoint has different. A choice may be written in
     * either; the source wins. By default it changes nothing.
     */
    protected function config(ApiConfig $config): ApiConfig
    {
        return $config;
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
     * The configuration of a source class, with no source built: what its
     * contract filled, changed by the config() of the source. config() reads
     * nothing of the source but the configuration it receives.
     *
     * @internal Read by a table, for the order its list starts in.
     *
     * @param  class-string<self<Model>>  $sourceClass
     * @param  ApiConfig  $contract  the configuration of its contract, as its contract filled it
     */
    final public static function configOf(string $sourceClass, ApiConfig $contract): ApiConfig
    {
        ApiConfigs::refuseMovedOfASource($sourceClass);
        $source = new ReflectionClass($sourceClass)->newInstanceWithoutConstructor();

        return (new ApiConfigs)->ofSource($contract, $source->config(...), $sourceClass);
    }

    /**
     * A page of records, filtered and sorted as the criteria ask. The context
     * is the one of the page or of the block that asks, and path() is handed
     * the same.
     *
     * @param  DataContext<Model>  $context
     * @return ModelCollection<T>
     */
    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        $path = $this->path($context, $criteria) ?? throw SourceException::hasNoPath(static::class, 'list');
        $this->refuseAnEmptyPiece($path, 'list', $criteria);

        return $this->collectionFrom($this->api->getPaginated($path, $this->forTheApi($criteria)));
    }

    /**
     * One record. The context is the one of the page or of the block that
     * asks, and carries the parent, when the record is nested; path() is
     * handed the same.
     *
     * @param  DataContext<Model>  $context
     * @return T
     */
    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        $path = $this->path($context, null) ?? throw SourceException::hasNoPath(static::class, 'find');
        $this->refuseAnEmptyPiece($path.'/'.rawurlencode($id), 'find', null);

        return $this->modelFrom($this->api->getOne($path.'/'.rawurlencode($id)));
    }

    /**
     * Creates a record: POST on path(), with the values of the form as
     * data() shapes them, under the names the API uses. It answers the
     * record the API created. It is sent once, and never tried again.
     *
     * @param  DataContext<Model>  $context
     * @return T
     */
    public function create(DataContext $context): Model
    {
        $path = $this->path($context, null) ?? throw SourceException::hasNoPath(static::class, 'create');
        $this->refuseAnEmptyPiece($path, 'create', null);
        $values = $this->valuesSent($context, 'create');

        return $this->modelFrom($this->written(fn (): ApiRecord => $this->api->post($path, $values)));
    }

    /**
     * Changes the record in focus: PUT on path() plus its id, with the values
     * of the form as data() shapes them, under the names the API uses. The
     * version the record was read with goes in a header, when it has one, so
     * the API refuses the write over a record that changed meanwhile. It
     * answers the record as the API has it now. It is sent once, and never
     * tried again.
     *
     * @param  DataContext<Model>  $context
     * @return T
     */
    public function update(DataContext $context): Model
    {
        $model = $context->model ?? throw SourceException::hasNoRecord(static::class, 'update');
        $path = $this->pathOf($context, $model, 'update');
        $values = $this->valuesSent($context, 'update');

        return $this->modelFrom($this->written(fn (): ApiRecord => $this->api->put($path, $values, $model->meta->version)));
    }

    /**
     * Deletes the record in focus: DELETE on path() plus its id, with the
     * version the record was read with in a header, when it has one. It is
     * sent once, and never tried again.
     *
     * @param  DataContext<Model>  $context
     */
    public function delete(DataContext $context): void
    {
        $model = $context->model ?? throw SourceException::hasNoRecord(static::class, 'delete');

        $this->api->delete($this->pathOf($context, $model, 'delete'), $model->meta->version);
    }

    /**
     * The rules of the data that leaves: it receives the context of a write
     * and answers it with the values of its form as they are sent, written
     * with $context->formData(fn (DataContext $context): FormData => ...).
     * It runs before every create() and update(). By default it changes
     * nothing.
     *
     * @param  DataContext<Model>  $context
     * @return DataContext<Model>
     */
    protected function data(DataContext $context): DataContext
    {
        return $context;
    }

    /**
     * The path of one record: path() plus its id.
     *
     * @param  DataContext<Model>  $context
     */
    private function pathOf(DataContext $context, Model $model, string $operation): string
    {
        $path = ($this->path($context, null) ?? throw SourceException::hasNoPath(static::class, $operation)).'/'.rawurlencode($model->id);
        $this->refuseAnEmptyPiece($path, $operation, null);

        return $path;
    }

    /**
     * The values a write sends: the ones of the form, as data() shapes them,
     * under the names the API uses.
     *
     * @param  DataContext<Model>  $context
     * @return array<string, mixed>
     */
    private function valuesSent(DataContext $context, string $operation): array
    {
        $values = ($this->data($context)->formData ?? throw SourceException::hasNoFormData(static::class, $operation))->all();

        /** @var array<string, mixed> */
        return $this->api->config()->model->convertsToSnakeCase() ? Names::keysToSnakeCase($values) : $values;
    }

    /**
     * Runs a write. When the API answers that the data is not valid, the
     * messages of each field come under the name the project uses for it.
     *
     * @template R
     *
     * @param  Closure(): R  $write
     * @return R
     */
    private function written(Closure $write): mixed
    {
        try {
            return $write();
        } catch (ValidationException $invalid) {
            if (! $this->api->config()->model->convertsToSnakeCase()) {
                throw $invalid;
            }

            $fields = [];

            foreach ($invalid->error->fields as $name => $messages) {
                $fields[Names::toCamelCase($name)] = $messages;
            }

            throw new ValidationException($invalid->status, new ApiError($invalid->error->message, $fields));
        }
    }

    /**
     * The model of a record the Api tool answered.
     *
     * @return T
     */
    protected function modelFrom(ApiRecord $record): Model
    {
        return $this->toModel(new Payload(
            $this->api->config()->model->convertsToSnakeCase() ? Names::keysToCamelCase($record->attributes) : $record->attributes,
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
     * A path built with an empty value is refused before the API is asked: an
     * empty segment ("/users//events"), an end where a value was expected
     * ("/orders/"), or a filter that goes in the path with no value. The API
     * would answer something else than what was meant, or an error that says
     * nothing of the cause.
     */
    private function refuseAnEmptyPiece(string $path, string $operation, ?Criteria $criteria): void
    {
        $address = (string) parse_url($path, PHP_URL_PATH);

        if (str_contains($address, '//') || ($address !== '/' && str_ends_with($address, '/'))) {
            throw SourceException::emptyInPath(static::class, $operation, $path);
        }

        if ($criteria === null) {
            return;
        }

        foreach ($this->api->config()->request->url->resolvedFiltersInPath() as $name) {
            if (array_key_exists($name, $criteria->filters) && $criteria->filter($name) === null) {
                throw SourceException::emptyFilterInPath(static::class, $operation, $name, $path);
            }
        }
    }

    /**
     * The criteria as the API is asked them: the size and the order the
     * configuration gives when the criteria say none, the filters that go in
     * the address taken out of the query, and every name under the one the
     * API uses. The field of an order is translated by sortableAs(), or
     * converted as any name is.
     */
    private function forTheApi(Criteria $criteria): Criteria
    {
        $config = $this->api->config();
        $snakeCase = $config->model->convertsToSnakeCase();
        $inPath = $config->request->url->resolvedFiltersInPath();
        $filters = [];

        foreach ($criteria->filters as $name => $value) {
            if (! in_array($name, $inPath, true)) {
                $filters[$snakeCase ? Names::toSnakeCase($name) : $name] = $value;
            }
        }

        [$orderBy, $orderDir] = $criteria->orderBy !== null
            ? [$criteria->orderBy, $criteria->orderDir]
            : ($config->request->resolvedSortBy() ?? [null, $criteria->orderDir]);

        return new Criteria(
            $filters,
            $orderBy === null ? null : ($config->model->resolvedSortableAs()[$orderBy] ?? ($snakeCase ? Names::toSnakeCase($orderBy) : $orderBy)),
            $orderDir,
            $criteria->page,
            $criteria->pageSize ?? $config->request->resolvedPageSize(),
            $criteria->cursor,
        );
    }
}
