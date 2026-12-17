<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Piece\PieceFactory;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Tests\Fixtures\RowClick\AboutPage;
use Trama\Tests\Fixtures\RowClick\LoomPage;
use Trama\Tests\Fixtures\RowClick\LoomPanel;

/*
 * A text that leads somewhere: link() of a text piece and of a text column,
 * to an address written whole or to a page of the panel by the values of its
 * address. An address of another site opens in a new tab; an address that
 * runs code is refused when it is written.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LoomPanel::routes());
    app('router')->getRoutes()->refreshNameLookups();
});

dataset('places of a link', [
    'a display' => [fn (): PieceFactory => new DisplayFactory],
    'a cell' => [fn (): PieceFactory => new CellFactory],
    'a page' => [fn (): PieceFactory => new BlockFactory],
]);

/** The panel of looms is the one the request draws for, as it is while a block of it updates. */
function drawnForTheLooms(): void
{
    request()->attributes->set(PanelRoutes::DRAWN_FOR, LoomPanel::class);
}

it('leads a text to an address written whole, as a link, the text escaped in it', function (Closure $factory): void {
    expect($factory()->text('Orders & more')->link('/orders?status=open&page=2')->draw())
        ->toBe('<a class="trama-link" href="/orders?status=open&amp;page=2">Orders &amp; more</a>');
})->with('places of a link');

it('opens an address of another site in a new tab, with nothing of the panel handed to it', function (string $address, bool $newTab): void {
    $html = new DisplayFactory()->text('Go')->link($address)->draw();

    expect(str_contains($html, ' target="_blank" rel="noopener noreferrer"'))->toBe($newTab);
})->with([
    'another site' => ['https://acme.test/loom', true],
    'another site, with no scheme' => ['//acme.test/loom', true],
    'this site, written whole' => ['http://localhost/looms', false],
    'this site, in capitals' => ['HTTP://LOCALHOST/looms', false],
    'from the root of this site' => ['/looms', false],
    'a page next to this one' => ['looms/north', false],
    'an email' => ['mailto:ana@acme.test', false],
    'a telephone' => ['tel:+351210000000', false],
]);

it('refuses an address that runs code, however it is written, when it is written', function (string $address, string $scheme): void {
    expect(fn () => new DisplayFactory()->text('Click')->link($address))
        ->toThrow(LogicException::class, "The link of the text [Click] leads to [{$address}], an address of the scheme [{$scheme}], which a link of the panel does not open: it could run code on the screen of whoever is signed in. A link leads to an address of a site, written whole with http or https, such as 'https://acme.test/orders/12', or from the root of the site, such as '/orders'; to mailto: or tel:; or to a page of the panel: ->link(OrderPage::class, id: \$id).");
})->with([
    'javascript' => ['javascript:alert(1)', 'javascript'],
    'in capitals, after spaces' => ['  JavaScript:alert(1)', 'javascript'],
    'with a tab inside its scheme' => ["java\tscript:alert(1)", 'javascript'],
    'with a new line inside its scheme' => ["java\nscript:alert(1)", 'javascript'],
    'a document of data' => ['data:text/html;base64,PHNjcmlwdD4=', 'data'],
    'vbscript' => ['vbscript:msgbox(1)', 'vbscript'],
]);

it('refuses an empty address, and values given to an address that is not a page', function (): void {
    $display = new DisplayFactory;

    expect(fn () => $display->text('Go')->link('  '))
        ->toThrow(LogicException::class, "The link of the text [Go] leads to an empty address. A link leads to an address written whole, such as 'https://acme.test/orders/12', or to a page of the panel: ->link(OrderPage::class, id: \$id).")
        ->and(fn () => $display->text('Go')->link('https://acme.test', id: '12'))
        ->toThrow(LogicException::class, "The link of the text [Go] gives values to [https://acme.test], which is not a page of Trama. Values are of a page of the panel: ->link(OrderPage::class, id: \$id). An address written whole takes none: ->link('https://acme.test/orders/12').");
});

it('leads a text to a page of the panel, with the values of its address by name', function (Closure $factory): void {
    drawnForTheLooms();

    expect($factory()->text('Jacquard')->link(LoomPage::class, workshop: 'north', loom: 'jacquard')->draw())
        ->toBe('<a class="trama-link" href="/looms/north/jacquard">Jacquard</a>')
        ->and($factory()->text('About')->link(AboutPage::class)->draw())
        ->toBe('<a class="trama-link" href="/looms/about">About</a>');
})->with('places of a link');

it('refuses the values of a page as openInPage() refuses them, when the text is drawn', function (Closure $link, string $message): void {
    drawnForTheLooms();
    $piece = $link(new DisplayFactory()->text('Jacquard'));

    expect(fn () => $piece->draw())->toThrow(LogicException::class, $message);
})->with([
    'a name missing' => [fn ($text) => $text->link(LoomPage::class, workshop: 'north'), 'The link of the text [Jacquard] opens ['.LoomPage::class.'] without [loom]. The route [/looms/{workshop}/{loom}] names: workshop, loom.'],
    'a name too many' => [fn ($text) => $text->link(LoomPage::class, workshop: 'north', loom: 'jacquard', colour: 'red'), 'The link of the text [Jacquard] gives ['.LoomPage::class.'] [colour], which the route [/looms/{workshop}/{loom}] does not have. The route names: workshop, loom.'],
    'a value with no name' => [fn ($text) => $text->link(LoomPage::class, 'north', 'jacquard'), 'The link of the text [Jacquard] gives ['.LoomPage::class.'] a value with no name. The route [/looms/{workshop}/{loom}] names: workshop, loom.'],
    'values to a page with no name' => [fn ($text) => $text->link(AboutPage::class, id: '1'), 'The link of the text [Jacquard] gives ['.AboutPage::class.'] the values [id], and the route [/looms/about] has no name between braces.'],
]);

it('refuses a link to a page drawn where no panel is', function (): void {
    expect(fn () => new DisplayFactory()->text('About')->link(AboutPage::class)->draw())
        ->toThrow(LogicException::class, 'The link of the text [About] leads to the page ['.AboutPage::class.'], and is drawn where no panel is: a page has its address in the routes of a panel, and a link to it is drawn in that panel.');
});

it('stays a text: its size, its colour and its label, and a missing text leads nowhere', function (): void {
    $display = new DisplayFactory;

    expect($display->text('Acme')->link('/acme')->size(Size::Large)->label('Owner')->draw())
        ->toContain('<dt class="trama-display-label">Owner</dt>', 'trama-display-size-', '<a class="trama-link" href="/acme">Acme</a>')
        ->and($display->text(null)->link('/acme')->draw())->not->toContain('<a ')
        ->and($display->text('A long name that is cut')->link('/acme')->lineClamp(1)->draw())->toContain('<a class="trama-link" href="/acme">A long name that is cut</a>');
});

it('leads the text of each row of a text column to the same address, also the text its function writes', function (): void {
    drawnForTheLooms();
    $column = new ColumnFactory;

    expect($column->text('name')->link(AboutPage::class)->cellOf(['name' => 'Jacquard'])->content->toHtml())
        ->toBe('<a class="trama-link" href="/looms/about">Jacquard</a>')
        ->and($column->text('name', fn (array $row): string => strtoupper($row['name']))->link('https://acme.test')->cellOf(['name' => 'jacquard'])->content->toHtml())
        ->toBe('<a class="trama-link" href="https://acme.test" target="_blank" rel="noopener noreferrer">JACQUARD</a>')
        ->and(fn () => $column->text('name')->link('javascript:alert(1)'))
        ->toThrow(LogicException::class, 'The link of the column [name] leads to [javascript:alert(1)], an address of the scheme [javascript]');
});

it('leads nowhere with a null address: the text is drawn with no link, as while a display loads', function (Closure $factory): void {
    expect($factory()->text('Acme')->link(null)->draw())->toBe('Acme')
        ->and($factory()->text(null)->link(null)->draw())->not->toContain('<a ')
        ->and(new ColumnFactory()->text('name')->link(null)->cellOf(['name' => 'Jacquard'])->content->toHtml())->toBe('Jacquard');
})->with('places of a link');

it('refuses values given to a null address', function (): void {
    expect(fn () => new DisplayFactory()->text('Go')->link(null, id: '12'))
        ->toThrow(LogicException::class, 'The link of the text [Go] gives values to no address. Values are of a page of the panel: ->link(OrderPage::class, id: $id).');
});
