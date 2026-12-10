<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use Trama\Data\DataContext;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Shape;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;

/** The six repositories of the person pushed to last, on the dashboard, with no way to more. */
final class RecentRepositoryTable extends Table
{
    public function source(): string
    {
        return RecentRepositorySource::class;
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('fullName')->label('Repository')->avatar('ownerAvatarUrl', fn (Repository $repository): Shape => $repository->ownerIsOrganization ? Shape::Rounded : Shape::Circle),
            $column->text('language'),
            $column->text('pushedAt')->label('Last push'),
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
            ->title('No repositories yet')
            ->description('The repositories pushed to last will show up here.')
            ->icon(Icon::FolderOpen);
    }
}
