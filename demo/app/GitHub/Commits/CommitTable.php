<?php

declare(strict_types=1);

namespace App\GitHub\Commits;

use App\GitHub\Repositories\RepositorySource;
use Trama\Data\DataContext;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;

/** The six latest commits of a repository the person chooses, on the dashboard. */
final class CommitTable extends Table
{
    public function source(): string
    {
        return CommitSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->select('repository')
                ->optionsFrom(RepositorySource::class, 'fullName', 'fullName')
                ->searchable()
                ->selectedFirst(),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('message')->wrap(),
            $column->text('author')->avatar('authorAvatarUrl'),
            $column->text('committedAt')->label('When'),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->pagination->size(10)->withoutControls();
        $config->filters->applyOnChange()->labelsInside();

        return $config;
    }

    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        return $emptyState
            ->title('No commits')
            ->description('Choose a repository: its latest commits will show up here.')
            ->icon(Icon::CodeBracket);
    }
}
