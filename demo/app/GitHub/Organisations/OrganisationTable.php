<?php

declare(strict_types=1);

namespace App\GitHub\Organisations;

use Trama\Screen\Part\TitleStyle;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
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
            $column->raw('login', fn (CellFactory $cell, Organisation $organisation): array => [
                $cell->row([
                    $cell->avatar($organisation->avatarUrl, $organisation->login)->shape(Shape::Rounded),
                    $cell->text($organisation->login),
                ])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small),
            ])->label('Organisation'),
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
            ->title('Organisations that have not granted access to this app are not listed.', fn (TitleStyle $title) => $title->icon(Icon::BuildingOffice2)->description('A member can ask an owner of the organisation to approve this app.'));
    }
}
