<?php

declare(strict_types=1);

namespace App\GitHub\Issues;

use Trama\Screen\Part\TitleStyle;
use App\GitHub\Repositories\RepositorySource;
use Trama\Data\DataContext;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableConfig;

final class IssueTable extends Table
{
    public function source(): string
    {
        return IssueSource::class;
    }

    /**
     * The list opens on the open issues. Whose issues is called "filter" by
     * GitHub, and travels under that name.
     */
    public function filters(FieldFactory $field): array
    {
        return [
            $field->select('state')
                ->options(['open' => 'Open', 'closed' => 'Closed'])
                ->selected('open'),
            $field->select('filter')
                ->label('Whose')
                ->options(['assigned' => 'Assigned to me', 'created' => 'Created by me', 'mentioned' => 'Mentioning me']),
            $field->select('repository')
                ->optionsFrom(RepositorySource::class, 'fullName', 'fullName')
                ->searchable(),
        ];
    }

    public function columns(ColumnFactory $column): array
    {
        return [
            $column->text('title'),
            $column->text('repository'),
            $column->text('kind'),
            // GitHub writes "open" and "closed": the list shows them with a capital.
            $column->text('state', fn (Issue $issue): string => ucfirst($issue->state)),
            $column->dateTime('updatedAt')->label('Updated')->sortable(),
        ];
    }

    public function config(TableConfig $config): TableConfig
    {
        $config->request->pageSize(10);
        $config->pagination->sizes([10, 25, 50, 100]);

        return $config;
    }

    public function emptyState(EmptyStateFactory $emptyState, DataContext $context): EmptyState
    {
        return $emptyState
            ->title('No issues yet', fn (TitleStyle $title) => $title->icon(Icon::ChatBubbleLeftRight)->description('The issues of the repositories this account sees will show up here.'));
    }
}
