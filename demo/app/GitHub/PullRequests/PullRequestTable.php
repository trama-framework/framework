<?php

declare(strict_types=1);

namespace App\GitHub\PullRequests;

use App\GitHub\Repositories\RepositorySource;
use Trama\Data\DataContext;
use Trama\Screen\Color;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;

/** The six pull requests updated last of a repository the person chooses, on the dashboard. */
final class PullRequestTable extends Table
{
    public function source(): string
    {
        return PullRequestSource::class;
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
            $column->text('title')->wrap(),
            $column->text('state')->badge(fn (PullRequest $pull): Color => match ($pull->state) {
                'Open' => Color::Success,
                'Draft' => Color::Muted,
                default => Color::Danger,
            }),
            $column->text('author')->avatar('authorAvatarUrl'),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(6);
        $config->pagination->withoutControls();
        $config->filters->applyOnChange()->labelsInside();

        return $config;
    }

    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        return $emptyState
            ->title('No pull requests')
            ->description('Choose a repository: its pull requests will show up here.')
            ->icon(Icon::ArrowsRightLeft);
    }
}
