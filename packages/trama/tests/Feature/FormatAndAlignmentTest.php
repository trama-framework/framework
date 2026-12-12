<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Screen;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\TableFilters;
use Trama\Tests\Fixtures\Configured\ConfiguredPanel;
use Trama\Tests\Fixtures\Configured\FormattedTable;
use Trama\Tests\Fixtures\Data\GroupSource;

/*
 * A text read from a model, written by the project with format(): in a text
 * column and in a select whose options a source answers. And a value of a
 * display at the left, in the center or at the right of its room. Against
 * the demo API.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ConfiguredPanel::routes());

    test()->post('/configured/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

// format() of a text column

it('shows in a text column what format() writes from the row, escaped as any value', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf(
        [$column->text('title')->format(fn (array $row): string => "<b>{$row['title']}</b> by {$row['author']}")],
        [['id' => '1', 'title' => 'Loom', 'author' => 'Ada']],
    );

    expect($html)->toContain('<div class="fi-ta-text fi-ta-text-item fi-size-sm">&lt;b&gt;Loom&lt;/b&gt; by Ada</div>')
        ->not->toContain('<b>Loom</b>');
});

it('draws the short dash of a missing value where format() answers null or nothing, with words for a screen reader', function (?string $answer): void {
    $column = new ColumnFactory;

    $html = aTableOf([$column->text('title')->format(fn (array $row): ?string => $answer)], [['id' => '1', 'title' => 'Loom']]);

    expect($html)->toContain('<span class="trama-display-color-muted"><span aria-hidden="true">'.e(__('trama::display.missing')).'</span><span class="fi-sr-only">'.e(__('trama::display.missing_label')).'</span></span>')
        ->not->toContain('Loom');
})->with(['null' => [null], 'nothing' => ['']]);

it('shows the formatted text in the badge of a badge column, with the colour its own function gives', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf(
        [$column->badge('state', fn (array $row): Color => $row['state'] === 'open' ? Color::Success : Color::Danger)->format(fn (array $row): string => ucfirst($row['state']).' since '.$row['since'])],
        [['id' => '1', 'state' => 'open', 'since' => 'May']],
    );

    expect($html)->toContain('<span class="trama-badge trama-badge-success trama-piece-badge" title="Open since May">Open since May</span>');
});

it('refuses a format() whose function answers something that is not a text or null, naming the column', function (): void {
    $column = new ColumnFactory;

    expect(fn () => aTableOf([$column->text('total')->format(fn (array $row): int => 12)], [['id' => '1', 'total' => '12']]))
        ->toThrow(LogicException::class, 'The column [total] has a format whose function answered something that is not a text or null: a int.');
});

it('sorts a formatted column by its name and asks the API by it, as before', function (): void {
    config()->set('configured-table', FormattedTable::class);
    $calls = callsFromHere();

    // The page places it with the page: it is drawn at once.
    $loaded = (string) $this->get('/configured/any?sort=name&dir=desc')->assertOk()->getContent();

    expect($loaded)->toMatch('#<div class="fi-ta-text fi-ta-text-item fi-size-sm">[\p{Lu} \'.-]+ of [^<]+</div>#u')
        ->toContain('wire:click="sortBy(&quot;name&quot;)"')
        ->and($calls->getArrayCopy()[1][1])->toMatchArray(['order_by' => 'name', 'order_dir' => 'desc']);
});

// format() of a select over a source

it('writes the label of each option a source answers with format(), and keeps the value sent and kept in the address', function (): void {
    config()->set('configured-table', FormattedTable::class);
    $calls = callsFromHere();

    $loaded = (string) $this->get('/configured/any?filter[group]=2')->assertOk()->getContent();

    expect(optionsDrawn($loaded, 'filter-group'))->toBe(['' => 'Any', '1' => '1 · Retail', '2' => '2 · Wholesale', '3' => '3 · Workshop'])
        // The chosen one shows its formatted label in the box; what is sent is its id.
        ->and($loaded)->toContain("selectedLabel: '2 · Wholesale'")
        ->and($calls->getArrayCopy()[1])->toBe(['/customers', ['group' => '2', 'page' => '1', 'page_size' => '5']])
        // The search looks in what the person sees: the formatted labels are the list it searches.
        ->and(str_replace('"', '"', html_entity_decode($loaded, ENT_QUOTES)))->toContain('searchable: true');
});

it('refuses format() on a select whose options are written in the code, in the filters of a table and in a form', function (): void {
    $table = aConfiguredTable(fn (FieldFactory $field): array => [$field->select('state')->options(['open' => 'Open'])->format(fn (object $record): string => 'x')]);

    expect(fn () => app(TableFilters::class)->of($table))
        ->toThrow(LogicException::class, 'The table ['.$table::class.'] lists the select [state] with format() and its options written with options(). format() writes the label of an option from a record a source answers, with optionsFrom(); write the options of a list in the code as they are to be shown.')
        ->and(fn () => app(FieldRenderer::class)->render((new FieldFactory)->select('state')->options(['open' => 'Open'])->format(fn (object $record): string => 'x'), null, [], 'formData.state'))
        ->toThrow(LogicException::class, 'The field at [formData.state] is the select [state] with format() and its options written with options().');
});

it('refuses format() on a select of a form over a source, as any select of a form over a source', function (): void {
    expect(fn () => app(FieldRenderer::class)->render((new FieldFactory)->select('group')->optionsFrom(GroupSource::class, value: 'id', label: 'label')->format(fn (object $record): string => 'x'), null, [], 'formData.group'))
        ->toThrow(LogicException::class, 'only the filters of a table read the options of a source');
});

// horizontalAlignment() of a container: its text, which the text of its items and their labels inherit

it('places a text and its label at the left by default, or in the center or at the right, by the stack that holds it', function (?HorizontalAlignment $alignment, string $class): void {
    $display = new DisplayFactory;
    $stack = $display->stack([$display->text('1,204')->label('Followers')]);

    $html = app(DisplayRenderer::class)->render([$alignment === null ? $stack : $stack->horizontalAlignment($alignment)])->render();

    expect($html)->toContain('<div class="trama-container trama-stack'.$class.'">');
})->with([
    'by default' => [null, ''],
    // Written, the left is its own: it overrides one it would inherit.
    'at the left' => [HorizontalAlignment::Left, ' trama-align-left'],
    'in the center' => [HorizontalAlignment::Center, ' trama-align-center'],
    'at the right' => [HorizontalAlignment::Right, ' trama-align-right'],
]);

it('aligns the text of the items of a grid, as text-align is inherited, and the label of a piece on its own', function (): void {
    $display = new DisplayFactory;

    $html = app(DisplayRenderer::class)->render([
        $display->grid([$display->text('12')->label('Open', fn (LabelStyle $label) => $label->horizontalAlignment(HorizontalAlignment::Right, from: Screen::Medium))])->columns(1, from: Screen::Medium)->horizontalAlignment(HorizontalAlignment::Center),
    ])->render();

    expect(classesOf($html, 'trama-grid')[0])->toContain('trama-align-center')
        ->and($html)->toContain('<dt class="trama-display-label trama-medium-align-right">Open</dt>');
});
