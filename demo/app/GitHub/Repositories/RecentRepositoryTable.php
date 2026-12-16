<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use Trama\Screen\Part\TitleStyle;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Data\DataContext;
use Trama\Screen\Icon\Icon;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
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
            // An organisation has a square picture with rounded corners, and a person a round one, as GitHub draws them.
            $column->raw('fullName', fn (CellFactory $cell, Repository $repository): array => [
                $cell->row([
                    $cell->avatar($repository->ownerAvatarUrl, $repository->owner)->shape($repository->ownerIsOrganization ? Shape::Rounded : Shape::Circle),
                    $cell->text($repository->fullName),
                ])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small),
            ])->label('Repository'),
            $column->text('language'),
            $column->dateTime('pushedAt')->label('Last push'),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(6);
        $config->pagination->withoutControls();

        return $config;
    }

    /** A click on a row opens the page of its repository, whose address has its owner and its name. */
    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInPage
    {
        return $nextStep->openInPage(RepositoryPage::class, owner: $context->model->owner, name: $context->model->name);
    }

    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        return $emptyState
            ->title('No repositories yet', fn (TitleStyle $title) => $title->icon(Icon::FolderOpen)->description('The repositories pushed to last will show up here.'));
    }
}
