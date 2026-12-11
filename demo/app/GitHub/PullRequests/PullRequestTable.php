<?php

declare(strict_types=1);

namespace App\GitHub\PullRequests;

use Trama\Data\DataContext;
use Trama\Screen\Color;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;

/** The ten pull requests of whoever is signed in updated last, in every repository, by state and by the role of the person, on the dashboard. */
final class PullRequestTable extends Table
{
    public function source(): string
    {
        return PullRequestSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->radio('state')
                ->options(['open' => 'Open', 'merged' => 'Merged', 'closed' => 'Closed', 'draft' => 'Draft'])
                ->selected('open')
                ->buttons(),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            // The title in two lines at most, and its repository as a badge on the line under it.
            $column->raw('title', fn (CellFactory $cell, PullRequest $pull): array => [
                $cell->text($pull->title)->lineClamp(2),
                $cell->newLine(),
                $cell->badge($pull->repository, Color::Primary),
            ])->wrap(),
            $column->text('state')->badge(fn (PullRequest $pull): Color => match ($pull->state) {
                'Open' => Color::Success,
                'Merged' => Color::Info,
                'Draft' => Color::Muted,
                default => Color::Danger,
            }),
            $column->text('author')->avatar('authorAvatarUrl'),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(10);
        $config->pagination->withoutControls();
        $config->filters->applyOnChange()->labelsInside();

        return $config;
    }

    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        return $emptyState
            ->title('No pull requests')
            ->description('The pull requests of this account, in every repository, will show up here.')
            ->icon(Icon::ArrowsRightLeft);
    }
}
