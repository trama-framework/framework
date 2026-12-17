<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCityPage;
use Trama\Screen\Gallery\GalleryRow;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;

/**
 * @internal
 */
final class LinkStory extends Story
{
    public function __construct(
        private DisplayFactory $display,
        private ColumnFactory $column,
    ) {}

    public function title(): string
    {
        return 'Link';
    }

    public function description(): string
    {
        return 'A text that leads somewhere, and stays a text, with its size, colour and weight: link() to an address written whole, or to a page of the panel with the values of its address by name, checked as openInPage() checks them. An address of another site opens in a new tab, with nothing of the panel handed to it. An address that runs code, such as javascript:, is refused when it is written. In a row that opens a page, the link of the text wins, and is reached by the keyboard.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('To another site, which opens in a new tab, and to a page of the panel', fn () => [
                $this->display->text('The handbook of the looms')->link('https://acme.test/handbook')->label('Elsewhere'),
                $this->display->text('Lisbon')->link(GalleryCityPage::class, city: 'lisbon')->size(Size::Large)->label('In the panel'),
            ]),
            StoryCase::tableThatOpens(
                'In a row that opens a page: the city leads to its own page, the rest of the row opens it too, and the handbook is another site',
                $this->onRowClick(...),
                fn () => [
                    $this->column->raw('name', self::city(...))->label('City'),
                    $this->column->text('country'),
                    $this->column->text('handbook')->link('https://acme.test/handbook'),
                ],
                rows: [
                    ['id' => 'lisbon', 'name' => 'Lisbon', 'country' => 'Portugal', 'handbook' => 'Handbook'],
                    ['id' => 'turin', 'name' => 'Turin', 'country' => 'Italy', 'handbook' => 'Handbook'],
                ],
            ),
        ];
    }

    /**
     * The name of the city of the row, leading to its page.
     *
     * @return list<Piece>
     */
    private static function city(CellFactory $cell, GalleryRow $city): array
    {
        return [
            $cell->text($city->text('name'))->link(GalleryCityPage::class, city: $city->id),
        ];
    }

    /**
     * Where a click on a row leads: the page of the city of the row.
     *
     * @param  DataContext<Model>  $context
     */
    public function onRowClick(DataContext $context, NextStepFactory $nextStep): OpenInPage
    {
        return $nextStep->openInPage(GalleryCityPage::class, city: $context->model->id ?? '');
    }
}
