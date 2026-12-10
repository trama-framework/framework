<?php

declare(strict_types=1);

namespace App\GitHub\Organisations;

use Trama\Data\DataContext;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Shape;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;

/** The organisations of the person, on the dashboard: the first ones, with no way to more. */
final class OrganisationTable extends Table
{
    public function source(): string
    {
        return OrganisationSource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('login')->label('Organisation')->avatar('avatarUrl', Shape::Rounded),
            $column->text('description')->wrap(),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(6);
        $config->pagination->withoutControls();

        return $config;
    }

    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        return $emptyState
            ->title('Organisations that have not granted access to this app are not listed.')
            ->description('A member can ask an owner of the organisation to approve this app.')
            ->icon(Icon::BuildingOffice2);
    }
}
