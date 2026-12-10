<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Data\DataContext;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** The customers, filtered by name and by whether they are blocked, with nothing selected: the list opens whole. */
final class WholeListTable extends Table
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->text('name')->label('Name has'),
            $field->select('blocked')->options(['true' => 'Blocked', 'false' => 'Active']),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('name')->sortable(),
            $column->text('billingAddress.city'),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(5);

        return $config;
    }

    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        return $emptyState->title('No customers yet');
    }
}
