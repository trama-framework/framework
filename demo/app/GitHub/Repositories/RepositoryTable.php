<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use Trama\Screen\Part\TitleStyle;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Data\DataContext;
use Trama\Data\SortDirection;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Icon\Icon;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\Shape;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;

final class RepositoryTable extends Table
{
    public function source(): string
    {
        return RepositorySource::class;
    }

    public function filters(FieldFactory $field): array
    {
        return [
            $field->select('owner')
                ->optionsFrom(OwnerSource::class, 'id', 'login')
                ->searchable(),
            $field->select('visibility')->options(['public' => 'Public', 'private' => 'Private']),
        ];
    }

    /** GitHub sorts this list by its full name and by when it was last pushed to, and by nothing else shown here. */
    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('fullName')->label('Name')->sortable(),
            // An organisation has a square picture with rounded corners, and a person a round one, as GitHub draws them.
            $column->raw('owner', fn (CellFactory $cell, Repository $repository): array => [
                $cell->row([
                    $cell->avatar($repository->ownerAvatarUrl, $repository->owner)->shape($repository->ownerIsOrganization ? Shape::Rounded : Shape::Circle),
                    $cell->text($repository->owner),
                ])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small),
            ]),
            // GitHub writes "public" and "private": the list shows them with a capital.
            $column->text('visibility', fn (Repository $repository): string => ucfirst($repository->visibility)),
            $column->text('language'),
            $column->text('access')->label('Your access'),
            $column->dateTime('pushedAt')->label('Last push')->sortable(),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        // The ones pushed to last first, until the person sorts by a column.
        $config->request->pageSize(10);
        $config->request->sortBy('pushedAt', SortDirection::Descending);
        $config->pagination->sizes([10, 25, 50, 100]);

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
            ->title('No repositories yet', fn (TitleStyle $title) => $title->icon(Icon::FolderOpen)->description('The repositories this account sees on GitHub will show up here.'));
    }
}
