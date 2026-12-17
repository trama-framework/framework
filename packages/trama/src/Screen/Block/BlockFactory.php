<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Trama\Data\Model;
use Trama\Data\Source;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Action\LinkAction;
use Trama\Screen\Action\UsedAction;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\PieceFactory;
use Trama\Screen\Table\Table;

/**
 * Builds the blocks of a page, and the pieces every place shares: a text, an
 * icon, an image, a badge, code, a line across. A page stacks what it holds;
 * newLine() has nothing to break there, and is refused. On a page, a text is
 * a paragraph, an icon is large and grey unless a colour is said, and an
 * image is large unless a size is said.
 */
final readonly class BlockFactory extends PieceFactory
{
    /**
     * A grid: its items in columns, in the order written, as a grid of CSS,
     * with no box around them. ->columns(3) has three columns on every
     * screen, ->columns(3, from: Screen::Medium) from that screen up;
     * without columns(), one column, as a grid of CSS with no template. Each
     * item says how many columns it takes with ->span() and where it begins
     * with ->start(), on every screen or from a screen. horizontalAlignment()
     * places each item in its cell and aligns their text; a text that says
     * its own stands at that side of its cell. It holds blocks and pieces,
     * and is of a page only: a display and a cell of a table have none. For
     * columns in a box, a section has columns() too.
     *
     * @param  list<mixed>  $items
     */
    public function grid(array $items): GridBlock
    {
        return new GridBlock($items);
    }

    /**
     * A table: the list of records a Table class describes.
     *
     * @param  class-string<Table>  $tableClass
     */
    public function table(string $tableClass): TableBlock
    {
        return new TableBlock($tableClass);
    }

    /**
     * A display: the pieces of one record, each with its label when it has
     * one. It only brings the record: it draws no frame and arranges
     * nothing. The function receives a factory of pieces and the record,
     * and returns the pieces in the order they are drawn, one under the
     * other, and the sections, rows and stacks that arrange them: a section
     * is the box, and has the columns; they hold pieces there, and no
     * block. A display has no grid. Which record is said with record(). A
     * display that loads apart is first called with null, for its skeleton.
     *
     * @param  Closure(DisplayFactory, ?Model): list<Piece>  $values
     */
    public function display(Closure $values): DisplayBlock
    {
        return new DisplayBlock($values);
    }

    /**
     * A form: one set of values, sent together. The function receives the
     * field factory and returns the fields, in the order they are drawn,
     * each bound by its name to the property of the record with that name,
     * and the tabs that hold some of them. Its record is said with record(),
     * and its buttons with actions(): a form draws none of its own, and at
     * least one submits. With no record it starts empty.
     *
     * @param  Closure(FieldFactory): list<Field<object>|TabsBlock>  $fields
     */
    public function form(Closure $fields): FormBlock
    {
        return new FormBlock($fields);
    }

    /**
     * A block of buttons: the function receives the action factory and
     * returns the buttons, in the order they are drawn,
     * $action->use(BlockCustomerAction::class) and $action->link(...). Its
     * record is said with record(): every action acts on it, and is there
     * when its visible() says so. After an action that stays, the block
     * draws again.
     *
     * @param  Closure(ActionFactory): list<UsedAction|LinkAction>  $actions
     */
    public function actions(Closure $actions): ActionsBlock
    {
        return new ActionsBlock($actions);
    }

    /**
     * A list of texts, drawn with the page: with bullets, or numbered with
     * ordered() when the order matters, as steps. It has at least one item.
     *
     * @param  list<string>  $items
     */
    public function list(array $items): ListBlock
    {
        return new ListBlock($items);
    }

    /**
     * A reference to one record: the source that finds it and its id. Writing
     * it calls nothing. A display and a form read it with ->record($reference), a table
     * takes it as the parent of its rows with ->parent($reference). Every
     * block that uses it loads with the others in one request when the first
     * is seen, and the record is read once for all; when the call fails,
     * each says so, and "Try again" on any asks again for all.
     *
     * @param  class-string<Source<covariant Model>>  $sourceClass
     */
    public function record(string $sourceClass, string $id): RecordReference
    {
        return new RecordReference($sourceClass, $id);
    }
}
