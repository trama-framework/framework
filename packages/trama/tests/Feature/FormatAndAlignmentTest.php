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

    expect($html)->toContain('<span class="trama-badge-missing" aria-hidden="true">'.e(__('trama::display.missing')).'</span><span class="fi-sr-only">'.e(__('trama::display.missing_label')).'</span>')
        ->not->toContain('Loom');
})->with(['null' => [null], 'nothing' => ['']]);

it('shows the formatted text in a badge, with the colour its own function gives, and keeps the avatar of the value', function (): void {
    $column = new ColumnFactory;

    $html = aTableOf(
        [$column->text('state')->format(fn (array $row): string => ucfirst($row['state']).' since '.$row['since'])->badge(fn (array $row): Color => $row['state'] === 'open' ? Color::Success : Color::Danger)->avatar('picture')],
        [['id' => '1', 'state' => 'open', 'since' => 'May', 'picture' => null]],
    );

    expect($html)->toContain('<span class="trama-badge trama-badge-success">Open since May</span>')
        // The avatar is not formatted: its initials are of the value itself.
        ->toContain('<span class="trama-avatar-initials">O</span>');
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

// horizontalAlignment() of a value of a display

it('places a value at the left by default, or in the center or at the right, its label and its text together', function (?HorizontalAlignment $alignment, string $class): void {
    $display = new DisplayFactory;
    $value = $display->value('Followers', '1,204');

    $html = app(DisplayRenderer::class)->render([$alignment === null ? $value : $value->horizontalAlignment($alignment), $display->value('Login', 'ada')])->render();

    expect($html)->toContain('<div class="trama-display-value'.$class.'">')
        // Only the value that says so: the other keeps the left.
        ->and(substr_count($html, '<div class="trama-display-value">'))->toBe($class === '' ? 2 : 1);
})->with([
    'by default' => [null, ''],
    'at the left' => [HorizontalAlignment::Left, ''],
    'in the center' => [HorizontalAlignment::Center, ' trama-align-center'],
    'at the right' => [HorizontalAlignment::Right, ' trama-align-right'],
]);

it('keeps the place of a value with its avatar, and in its skeleton, where the grey bar stands', function (): void {
    $display = new DisplayFactory;
    $values = [$display->value('Signed in as', 'Ada Lovelace')->avatar(null)->horizontalAlignment(HorizontalAlignment::Right)];

    expect(app(DisplayRenderer::class)->render($values)->render())->toMatch('#<div class="trama-display-value trama-align-right">\s*<dt class="trama-display-label">Signed in as</dt>\s*<dd class="[^"]* trama-with-avatar">#')
        ->and(app(DisplayRenderer::class)->skeleton($values, 'Loading')->render())->toMatch('#<div class="trama-display-value trama-align-right">\s*<dt class="trama-display-label">Signed in as</dt>\s*<dd class="[^"]*"><span class="trama-skeleton-bar"#');
});
