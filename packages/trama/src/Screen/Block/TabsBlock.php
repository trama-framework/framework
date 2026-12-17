<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Answered;
use Trama\Screen\Page\TabsViewData;
use Trama\Screen\Piece\Piece;

/**
 * Tabs: what each tab holds, shown one tab at a time, chosen by the labels
 * of the tabs. The first is open. They are a container, as a section, a row
 * and a stack are, and the same class wherever they are written: on a page
 * they hold blocks and pieces, in a display and in a cell pieces, and in a
 * form fields. They hold tabs only, each built with tab().
 *
 * What a closed tab holds is not seen: a block there loads when its tab is
 * opened, as any block loads when it is seen. The open tab is not kept in
 * the address: a page opened again opens on its first tab.
 *
 * The keys and the roles are the ones of the pattern of tabs of the web: the
 * tabs are one stop of the key Tab; the arrows move between them, Home and
 * End to the first and the last; Enter or Space opens the one in focus. A
 * screen reader hears a list of tabs, which one is chosen, and the panel
 * each one controls.
 */
final readonly class TabsBlock extends Block implements Piece
{
    use ComesWithPage;

    /**
     * @internal A project builds tabs with tabs() of the factory of its place.
     *
     * @param  list<mixed>  $tabs  at least one, each built with tab()
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     */
    public function __construct(
        public array $tabs,
        public bool $comesWithPage = false,
    ) {}

    /**
     * The tabs, checked: tabs only, and at least one, each with at least one
     * item.
     *
     * @internal
     *
     * @param  string  $where  the place, as a message names it: "The page [...]"
     * @param  string  $factory  the factory of that place, as an example writes it: "$block"
     * @param  string  $what  what a tab holds there: "block or piece", "piece", "field"
     * @return list<Tab>
     */
    public function checked(string $where, string $factory, string $what): array
    {
        if ($this->tabs === []) {
            throw new LogicException("{$where} has tabs with no tab. Tabs hold at least one: {$factory}->tabs([{$factory}->tab('Summary', [...])]).");
        }

        $tabs = [];

        foreach ($this->tabs as $position => $tab) {
            if (! $tab instanceof Tab) {
                throw new LogicException("{$where} has tabs that hold, at position {$position}, ".Answered::describe($tab).", which is not a tab. Tabs hold tabs only, each with its label and what it holds: {$factory}->tabs([{$factory}->tab('Summary', [...])]).");
            }

            if ($tab->items === []) {
                throw new LogicException("{$where} has the tab [{$tab->label}] with nothing in it. A tab holds at least one {$what}: {$factory}->tab('{$tab->label}', [...]).");
            }

            $tabs[] = $tab;
        }

        return $tabs;
    }

    /** A tab was written outside tabs, where it has nothing to open. */
    public static function tabOutside(Tab $tab, string $where, string $factory): LogicException
    {
        return new LogicException("{$where} has the tab [{$tab->label}] outside tabs. A tab stands inside tabs: {$factory}->tabs([{$factory}->tab('{$tab->label}', [...])]).");
    }

    /**
     * The tabs in a cell, where they hold pieces only, drawn as a page draws
     * them.
     */
    public function draw(): string
    {
        $contents = [];

        foreach ($this->checked('A cell', '$cell', 'piece') as $tab) {
            $drawn = [];

            foreach ($tab->items as $position => $item) {
                if ($item instanceof GridBlock) {
                    throw GridBlock::notOfACell();
                }

                if ($item instanceof Tab) {
                    throw self::tabOutside($item, 'A cell', '$cell');
                }

                if (! $item instanceof Piece) {
                    throw new LogicException("The tab [{$tab->label}] of a cell has, at position {$position}, ".Answered::describe($item).', which is not a piece. In a cell, a tab holds pieces only: write $cell->text(...) for a text.');
                }

                $drawn[] = new HtmlString($item->draw());
            }

            $contents[] = $drawn;
        }

        /** @var view-string $view */
        $view = 'trama::page.tabs';

        return view($view, ['tabs' => TabsViewData::of($this->labels(), $contents)])->render();
    }

    /**
     * The label of each tab, in order.
     *
     * @internal
     *
     * @return list<string>
     */
    public function labels(): array
    {
        return array_map(static fn (mixed $tab): string => $tab instanceof Tab ? $tab->label : '', $this->tabs);
    }
}
