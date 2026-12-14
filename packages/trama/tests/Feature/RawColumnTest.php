<?php

declare(strict_types=1);

use Illuminate\Support\HtmlString;
use Trama\Data\SortDirection;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Grammar;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\PieceFactory;
use Trama\Screen\Shape;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\Column;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\TableRenderer;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/*
 * A column whose cell is built from Trama pieces: never a text or HTML of its own.
 */

/** @param  list<Column>  $columns */
function drawnWithPieces(array $columns, array $rows, ?string $sortedBy = null): string
{
    return app(TableRenderer::class)->render(
        columns: $columns,
        rows: $rows,
        sortedBy: $sortedBy,
        sortDirection: SortDirection::Descending,
        sortMethod: 'sortBy',
        emptyState: new EmptyStateViewData(title: 'No commits', description: null),
    )->render();
}

/** The HTML inside the cell of a raw column, in a table of one row. */
function rawCell(Closure $pieces, array $row = ['id' => 1]): string
{
    $html = drawnWithPieces([(new ColumnFactory)->raw('message', $pieces)], [$row]);
    preg_match('#<div class="fi-ta-text fi-ta-text-item fi-size-sm trama-raw[^"]*">(.*?)</div>\s*</div>\s*</td>#s', $html, $found);

    return $found[1] ?? '';
}

it('draws its pieces one after the other, in the order written, each escaping what it shows', function (): void {
    $cell = rawCell(fn (CellFactory $cell, array $commit): array => [
        $cell->text("'"),
        $cell->text($commit['message']),
        $cell->newLine(),
        $cell->badge($commit['repository'], Color::Primary),
        $cell->text("'"),
    ], ['id' => 1, 'message' => 'Tighten <b>the</b> warp', 'repository' => 'acme/<loom>']);

    expect($cell)->toBe('&#039;Tighten &lt;b&gt;the&lt;/b&gt; warp<br><span class="trama-badge trama-badge-primary trama-piece-badge" title="acme/&lt;loom&gt;">acme/&lt;loom&gt;</span>&#039;');
});

it('draws a text with its size, colour and weight, plain without them, and a short dash where it is missing', function (): void {
    $cell = new CellFactory;

    expect($cell->text('Ada')->draw())->toBe('Ada')
        ->and($cell->text('Ada')->size(Size::Large)->color(Color::Muted)->weight(Weight::Bold)->draw())
        ->toBe('<span class="trama-display-size-large trama-display-color-muted trama-display-weight-bold">Ada</span>')
        ->and($cell->text(null)->draw())->toBe('<span class="trama-display-color-muted"><span aria-hidden="true">-</span><span class="fi-sr-only">None</span></span>');
});

it('draws each piece of the factory', function (): void {
    $cell = new CellFactory;

    expect($cell->icon(Icon::CheckCircle)->color(Color::Success)->draw())
        ->toStartWith('<span class="trama-display-color-success"><svg class="fi-icon fi-size-sm trama-piece-glyph"')
        ->and($cell->icon(Icon::CheckCircle)->label('Passed', fn (LabelStyle $label) => $label->hide())->draw())
        ->toMatch('#<dt class="trama-display-label fi-sr-only">Passed</dt>\s*<dd class="trama-display-text"><svg class="fi-icon fi-size-sm trama-piece-glyph"#')
        ->and($cell->image('https://example.com/logo.png', 'The logo of <Acme>')->size(Size::Medium)->draw())
        ->toBe('<img class="trama-picture trama-loading trama-picture-medium" src="https://example.com/logo.png" alt="The logo of &lt;Acme&gt;" loading="lazy">')
        ->and($cell->image(null, 'No logo')->draw())->toBe('')
        ->and($cell->avatar(null, 'Ada Lovelace')->shape(Shape::Rounded)->draw())->toBe('<span class="trama-avatar trama-shape-rounded" aria-hidden="true"><span class="trama-avatar-initials">AL</span></span>')
        ->and($cell->swatch('d73a4a')->draw())->toContain('background-color: #d73a4a')
        ->and($cell->swatch('red')->draw())->toBe('')
        ->and($cell->code('<?php echo 1;')->draw())->toBe('<span class="trama-piece-code trama-display-size-medium"><pre class="trama-code"><code>&lt;?php echo 1;</code></pre></span>')
        ->and($cell->code('make check')->grammar(Grammar::Shell)->size(Size::Small)->label('Command')->draw())->toMatch('#<dt class="trama-display-label">Command</dt>\s*<dd class="trama-display-text trama-display-size-small"><pre class="trama-code#')
        ->and($cell->code(null)->draw())->toContain('<span aria-hidden="true">-</span><span class="fi-sr-only">None</span>')
        ->and($cell->newLine()->draw())->toBe('<br>')
        ->and($cell->separator()->draw())->toBe('<hr class="trama-piece-separator">');
});

it('takes a piece of a project as an instance', function (): void {
    $piece = new readonly class implements Piece
    {
        public function draw(): string
        {
            return '<kbd>'.e('Ctrl <K>').'</kbd>';
        }
    };

    expect(rawCell(fn (CellFactory $cell): array => [$cell->text('Press '), $piece]))->toBe('Press <kbd>Ctrl &lt;K&gt;</kbd>');
});

it('refuses a string, HTML or anything else that is not a piece, and says to write a text piece', function (mixed $intruder, string $kind): void {
    expect(fn (): string => rawCell(fn (CellFactory $cell): array => [$cell->text('Ada'), $intruder]))
        ->toThrow(LogicException::class, "The column [message] has, at position 1 of its cell, {$kind}, which is not a piece. A cell holds pieces only, and never HTML: write \$cell->text(...) for a text.");
})->with([
    'a string' => ['<b>Ada</b>', 'a string'],
    'HTML' => [new HtmlString('<b>Ada</b>'), 'HTML (an Htmlable)'],
    'a number' => [12, 'a int'],
]);

it('refuses a function that answers something that is not an array', function (): void {
    expect(fn (): string => rawCell(fn (CellFactory $cell): string => 'Ada'))
        ->toThrow(LogicException::class, 'The column [message] has a function that answered something that is not a list of pieces: a string.');
});

it('draws the short dash for a cell with no piece', function (): void {
    $html = drawnWithPieces([(new ColumnFactory)->raw('labels', fn (CellFactory $cell): array => [])], [['id' => 1]]);

    expect($html)->toContain('<span class="trama-display-color-muted"><span aria-hidden="true">-</span><span class="fi-sr-only">None</span></span>')
        ->not->toContain('trama-raw');
});

it('takes its label and its sort from its field, wraps, and stands where the row says', function (): void {
    $html = drawnWithPieces([
        (new ColumnFactory)->raw('committedAt', fn (CellFactory $cell, array $row): array => [$cell->text($row['committedAt'])])
            ->sortable()->wrap()->verticalAlignment(VerticalAlignment::Center),
    ], [['id' => 1, 'committedAt' => '2026-12-04']], sortedBy: 'committedAt');

    expect($html)->toContain('Committed at', 'trama-raw trama-wrap', '2026-12-04', 'aria-sort="descending"', '<td class="fi-ta-cell trama-vertical-align-center">')
        ->toMatch('#sortBy.{0,20}committedAt#');
});

it('is in the skeleton of a table that loads apart, by its label', function (): void {
    $skeleton = app(TableRenderer::class)->skeleton([(new ColumnFactory)->raw('message', fn (CellFactory $cell): array => [])], 2, [], false, 'Loading')->render();

    expect($skeleton)->toContain('Message');
});

it('has the factory of pieces under the factory of each place', function (): void {
    expect(array_map(static fn (string $factory): bool => is_subclass_of($factory, PieceFactory::class), [CellFactory::class, DisplayFactory::class, BlockFactory::class]))->toBe([true, true, true]);
});

it('has every piece of Trama in the factory of pieces', function (): void {
    $made = array_map(
        static fn (ReflectionMethod $method): string => (string) $method->getReturnType(),
        new ReflectionClass(PieceFactory::class)->getMethods(ReflectionMethod::IS_PUBLIC),
    );

    $pieces = [];

    foreach (glob(__DIR__.'/../../src/Screen/Piece/*.php') ?: [] as $file) {
        $class = 'Trama\\Screen\\Piece\\'.basename($file, '.php');

        if (class_exists($class) && new ReflectionClass($class)->implementsInterface(Piece::class) && ! new ReflectionClass($class)->isAbstract()) {
            $pieces[] = $class;
        }
    }

    expect($pieces)->not->toBeEmpty()
        ->and(array_values(array_diff($pieces, $made)))->toBe([]);
});
