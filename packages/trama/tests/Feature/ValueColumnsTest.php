<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Trama\Data\Meta;
use Trama\Data\Ref;
use Trama\Screen\Color;
use Trama\Screen\Piece\DateText;
use Trama\Screen\Table\BadgeColumn;
use Trama\Screen\Table\ColumnFactory;
use Trama\Tests\Fixtures\Configured\ConfiguredPanel;
use Trama\Tests\Fixtures\Configured\NumberAnsweredTable;
use Trama\Tests\Fixtures\Configured\WrongTypeTable;
use Trama\Tests\Fixtures\Data\Order;
use Trama\Tests\Fixtures\Data\OrderItem;

/*
 * A column is of the type of its value: text(), number(), boolean(), date(),
 * dateTime() and ref(), each drawing through the piece of its type. A value
 * of another type is refused, and the table says its name. The function of a
 * column is its second argument.
 */

const MISSING_CELL = '<div class="fi-ta-text fi-ta-text-item fi-size-sm"><span class="trama-display-color-muted"><span aria-hidden="true">-</span><span class="fi-sr-only">None</span></span></div>';

afterEach(function (): void {
    unset($_ENV[DateText::DAY_FORMAT], $_ENV[DateText::DAY_AND_HOUR_FORMAT]);
});

/** The cells of a table of one column and these rows, in order: what each holds. */
function cellsOf(object $column, array $rows): array
{
    preg_match_all('#<div class="fi-ta-text fi-ta-text-item fi-size-sm[^"]*">(.*?)</div>#s', aTableOf([$column], $rows), $cells);

    return $cells[1];
}

function anOrder(?DateTimeImmutable $dueDate = null, ?Ref $customer = null): Order
{
    return new Order(
        id: '1',
        number: 'A-1042',
        total: 2409.0,
        paid: true,
        dueDate: $dueDate,
        createdAt: new DateTimeImmutable('2026-11-30 07:45'),
        customer: $customer,
        items: [new OrderItem('1', 'Thread', 2, '4.50', new Meta), new OrderItem('2', 'Shuttle', 1, '30.00', new Meta)],
        meta: new Meta,
    );
}

// A type, a method

it('draws each type through the piece of its type, from a model', function (): void {
    $column = new ColumnFactory;
    $order = anOrder(new DateTimeImmutable('2026-12-14'), new Ref('7', 'Acme & Sons'));

    expect(cellsOf($column->text('number'), [$order]))->toBe(['A-1042'])
        ->and(cellsOf($column->number('total'), [$order]))->toBe(['2409'])
        ->and(cellsOf($column->boolean('paid'), [$order]))->toBe(['true'])
        ->and(cellsOf($column->date('dueDate'), [$order]))->toBe(['Dec 14, 2026'])
        ->and(cellsOf($column->dateTime('createdAt'), [$order])[0])->toMatch('/^Nov 30, 2026, 7:45[\s\x{202F}]AM$/u')
        ->and(cellsOf($column->ref('customer'), [$order]))->toBe(['Acme &amp; Sons']);
});

it('draws the day of an instant in a column of dates', function (): void {
    expect(cellsOf((new ColumnFactory)->date('createdAt'), [anOrder()]))->toBe(['Nov 30, 2026']);
});

it('writes a date in a column with the letters the environment says', function (): void {
    $_ENV[DateText::DAY_FORMAT] = 'd/m/Y';
    $_ENV[DateText::DAY_AND_HOUR_FORMAT] = 'd/m/Y H:i';
    $column = new ColumnFactory;

    expect(cellsOf($column->date('createdAt'), [anOrder()]))->toBe(['30/11/2026'])
        ->and(cellsOf($column->dateTime('createdAt'), [anOrder()]))->toBe(['30/11/2026 07:45']);
});

it('reads a computed property of the model as any other, by the type it declares', function (): void {
    $column = new ColumnFactory;

    expect(cellsOf($column->number('totalWithTax'), [anOrder()]))->toBe(['3613.5'])
        ->and(cellsOf($column->text('totalText'), [anOrder()]))->toBe(['2,409.00'])
        ->and(cellsOf($column->number('itemCount'), [anOrder()]))->toBe(['2']);
});

it('accepts null in every column, and draws what an absent value draws', function (string $method): void {
    expect(aTableOf([(new ColumnFactory)->{$method}('value')], [['id' => '1', 'value' => null], ['id' => '2']]))
        ->toContain(MISSING_CELL)
        ->and(substr_count(aTableOf([(new ColumnFactory)->{$method}('value')], [['id' => '1', 'value' => null], ['id' => '2']]), MISSING_CELL))->toBe(2);
})->with(['text', 'number', 'boolean', 'date', 'dateTime', 'ref', 'badge']);

it('refuses a value of another type, naming the column, what it reads and what it received', function (string $method, mixed $value, string $message): void {
    expect(fn () => aTableOf([(new ColumnFactory)->{$method}('total')], [['id' => '1', 'total' => $value]]))
        ->toThrow(LogicException::class, $message);
})->with([
    'a number in text()' => ['text', 2409, 'The column [total] reads a text, and received a number.'],
    'a float in text()' => ['text', 0.5, 'The column [total] reads a text, and received a number.'],
    'a boolean in text()' => ['text', true, 'The column [total] reads a text, and received a boolean.'],
    'a date in text()' => ['text', new DateTimeImmutable('2026-12-14'), 'The column [total] reads a text, and received a date.'],
    'a reference in text()' => ['text', new Ref('7', 'Acme'), 'The column [total] reads a text, and received a reference.'],
    'a text in number()' => ['number', '2409', 'The column [total] reads a number, and received a text.'],
    'a boolean in number()' => ['number', false, 'The column [total] reads a number, and received a boolean.'],
    'a number in boolean()' => ['boolean', 1, 'The column [total] reads a boolean, and received a number.'],
    'a text in boolean()' => ['boolean', 'true', 'The column [total] reads a boolean, and received a text.'],
    'a text in date()' => ['date', '2026-12-14', 'The column [total] reads a date, and received a text.'],
    'a text in dateTime()' => ['dateTime', '2026-12-14T07:45:00Z', 'The column [total] reads a date, and received a text.'],
    'a number in dateTime()' => ['dateTime', 1797234300, 'The column [total] reads a date, and received a number.'],
    'a text in ref()' => ['ref', 'Acme', 'The column [total] reads a reference, and received a text.'],
    'a number in badge()' => ['badge', 3, 'The column [total] reads a text, and received a number.'],
    'a list in text()' => ['text', ['a', 'b'], 'The column [total] reads a text, and received a array.'],
    'another object in ref()' => ['ref', new Meta, 'The column [total] reads a reference, and received a Trama\Data\Meta.'],
]);

it('says the table in the refusal of a value of another type, as it passes it on', function (): void {
    config()->set('configured-table', WrongTypeTable::class);

    expect(thrownByThePage('/configured/any')?->getMessage())
        ->toBe('The table [Trama\Tests\Fixtures\Configured\WrongTypeTable]: the column [blocked] reads a text, and received a boolean.');
});

// The function of a column

it('shows in each column what its function, the second argument, writes from the row, escaped as any value', function (string $method, mixed $value): void {
    $cells = cellsOf(
        (new ColumnFactory)->{$method}('value', fn (array $row): string => "<b>{$row['title']}</b> by {$row['author']}"),
        [['id' => '1', 'value' => $value, 'title' => 'Loom', 'author' => 'Ada']],
    );

    expect($cells)->toBe(['&lt;b&gt;Loom&lt;/b&gt; by Ada']);
})->with([
    'text()' => ['text', 'a text'],
    'number()' => ['number', 2409],
    'boolean()' => ['boolean', true],
    'date()' => ['date', new DateTimeImmutable('2026-12-14')],
    'dateTime()' => ['dateTime', new DateTimeImmutable('2026-12-14 07:45')],
    'ref()' => ['ref', new Ref('7', 'Acme')],
]);

it('receives the model in the function, and formats a number as the project writes it', function (): void {
    expect(cellsOf((new ColumnFactory)->number('total', fn (Order $order): string => number_format($order->total, 2)), [anOrder()]))->toBe(['2,409.00']);
});

it('always runs the function, with an absent value too, which it treats as it wants', function (string $method): void {
    $asked = 0;

    $cells = cellsOf(
        (new ColumnFactory)->{$method}('value', function (array $row) use (&$asked): string {
            $asked++;

            return $row['value'] === null ? 'Not yet' : 'Something';
        }),
        [['id' => '1', 'value' => null]],
    );

    expect($cells)->toBe(['Not yet'])->and($asked)->toBe(1);
})->with(['text', 'number', 'boolean', 'date', 'dateTime', 'ref']);

it('wins with its function over the format of the language and over the one of the environment', function (): void {
    $column = (new ColumnFactory)->date('dueDate', fn (Order $order): ?string => $order->dueDate?->format('Y/m'));
    $order = anOrder(new DateTimeImmutable('2026-12-14'));

    expect(cellsOf($column, [$order]))->toBe(['2026/12']);

    $_ENV[DateText::DAY_FORMAT] = 'd/m/Y';

    expect(cellsOf($column, [$order]))->toBe(['2026/12']);
});

it('draws the short dash of a missing value where the function answers null or nothing', function (?string $answer): void {
    expect(aTableOf([(new ColumnFactory)->text('title', fn (array $row): ?string => $answer)], [['id' => '1', 'title' => 'Loom']]))
        ->toContain(MISSING_CELL)
        ->not->toContain('Loom');
})->with(['null' => [null], 'nothing' => ['']]);

it('refuses a number answered by the function, with a message that says to cast it', function (int|float $answer, string $described): void {
    expect(fn () => aTableOf([(new ColumnFactory)->number('total', fn (array $row): int|float => $answer)], [['id' => '1', 'total' => 12]]))
        ->toThrow(LogicException::class, "The column [total] has a function that answered something that is not a text or null: {$described}. The function of a column answers a text. Cast the number, as in (string) (\$order->total * 2), or format it, as number_format() does.");
})->with([[24, 'a int'], [1.5, 'a float']]);

it('refuses anything else answered by the function that is not a text', function (): void {
    try {
        aTableOf([(new ColumnFactory)->boolean('paid', fn (array $row): bool => true)], [['id' => '1', 'paid' => true]]);
    } catch (LogicException $refused) {
    }

    expect(($refused ?? null)?->getMessage())->toBe('The column [paid] has a function that answered something that is not a text or null: a bool.');
});

it('says the table in the refusal of what the function answered', function (): void {
    config()->set('configured-table', NumberAnsweredTable::class);

    expect(thrownByThePage('/configured/any')?->getMessage())
        ->toStartWith('The table [Trama\Tests\Fixtures\Configured\NumberAnsweredTable]: the column [name] has a function that answered something that is not a text or null: a int. The function of a column answers a text. Cast the number');
});

it('refuses a value of another type with a function too: the type is the one of the column', function (): void {
    expect(fn () => aTableOf([(new ColumnFactory)->text('total', fn (array $row): string => 'x')], [['id' => '1', 'total' => 12]]))
        ->toThrow(LogicException::class, 'The column [total] reads a text, and received a number.');
});

// A column of badges

it('keeps the signature of a column of badges: the property, then the function of the colour, and no function for its text', function (): void {
    $parameters = new ReflectionMethod(ColumnFactory::class, 'badge')->getParameters();

    expect(array_map(static fn (ReflectionParameter $parameter): string => $parameter->getName(), $parameters))->toBe(['name', 'color'])
        ->and(method_exists(BadgeColumn::class, 'format'))->toBeFalse();

    $html = aTableOf(
        [(new ColumnFactory)->badge('state', fn (array $row): Color => $row['state'] === 'Open' ? Color::Success : Color::Danger)],
        [['id' => '1', 'state' => 'Open']],
    );

    expect($html)->toContain('<span class="trama-badge trama-badge-success trama-piece-badge" title="Open">Open</span>');
});

it('has, for the six columns of a type, the function as the second argument and nothing after it', function (string $method): void {
    $parameters = new ReflectionMethod(ColumnFactory::class, $method)->getParameters();

    expect(array_map(static fn (ReflectionParameter $parameter): string => $parameter->getName(), $parameters))->toBe(['name', 'text'])
        ->and((string) $parameters[1]->getType())->toBe('?Closure');
})->with(['text', 'number', 'boolean', 'date', 'dateTime', 'ref']);

/** What a page threw while it drew its block: the fault itself, out of the error of the view around it. */
function thrownByThePage(string $address): ?Throwable
{
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ConfiguredPanel::routes());

    test()->post('/configured/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
    test()->withoutExceptionHandling();

    try {
        test()->get($address);
    } catch (Throwable $thrown) {
        // The page draws its block in its view: the fault comes wrapped in the error of the view.
        while ($thrown->getPrevious() !== null && ! $thrown instanceof LogicException) {
            $thrown = $thrown->getPrevious();
        }

        return $thrown;
    }

    return null;
}
