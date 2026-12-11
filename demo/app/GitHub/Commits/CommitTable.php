<?php

declare(strict_types=1);

namespace App\GitHub\Commits;

use App\GitHub\Repositories\PushedRepositorySource;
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

/** The ten latest commits of whoever is signed in, in every repository or in one they pushed to lately, on the dashboard. */
final class CommitTable extends Table
{
    public function source(): string
    {
        return CommitSource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            // Optional: with none, the commits of every repository.
            $field->select('repository')
                ->optionsFrom(PushedRepositorySource::class, 'fullName', 'fullName')
                ->searchable(),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            // The message in two lines at most, and its repository as a badge on the line under it.
            $column->raw('message', fn (CellFactory $cell, Commit $commit): array => [
                $cell->text($commit->message)->lineClamp(2),
                $cell->newLine(),
                $cell->badge($commit->repository, Color::Primary),
            ])->wrap(),
            $column->text('committedAt')->label('When'),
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
            ->title('No commits')
            ->description('The commits of this account, in every repository, will show up here.')
            ->icon(Icon::CodeBracket);
    }
}
