<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use LogicException;
use Trama\Data\Model;
use Trama\Data\Session;
use Trama\Screen\Action\ActionButtonViewData;
use Trama\Screen\Action\ActionContent;
use Trama\Screen\Action\ActionRenderer;
use Trama\Screen\Action\LinkAction;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\NextStep\PageAddresses;
use Trama\Screen\Page\Page;
use Trama\Screen\Panel\Panel;

/**
 * The block of actions of a page: a row of buttons, each an action on the
 * record of the block or a link. With a record it loads with the other
 * blocks of its reference, and draws, while it waits, a row of the height of
 * its buttons. After an action that stays it is asked again, and draws what
 * is visible then.
 *
 * Its state is where it is, as every block, and the action asked in its
 * modal. Nothing of its record is kept.
 *
 * @internal
 */
final class ActionsBlockComponent extends BlockComponent
{
    use RunsActions;

    public const string NAME = 'trama-actions-block';

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  int  $position  its place among the blocks of its page that draw something
     * @param  string  $pageRoute  for a block that loads apart, the route its page was drawn on
     * @param  array<array-key, mixed>  $routeValues  the values of the address of the page, by their names
     * @param  string  $reference  the key of the reference it shares with other blocks, or the empty text
     * @param  bool  $waiting  whether it waits, as its skeleton, for its reference to be seen
     * @param  string  $layer  OVER on a page opened over another, the empty text otherwise
     * @param  int  $opener  on a page opened over another, the place of the block under it that opened it
     */
    public function mount(string $panelClass, string $pageClass, int $position, string $pageRoute = '', array $routeValues = [], string $reference = '', bool $waiting = false, string $layer = '', int $opener = -1): void
    {
        $this->enter($panelClass, $pageClass, $position, $pageRoute, $routeValues, $reference, $waiting, $layer, $opener);
    }

    /** In the record, a block of actions is known by its page and its place there. */
    protected function recordedAs(): string
    {
        return $this->pageClass.'::actions('.$this->position.')';
    }

    /** A row of the height of its buttons, with nothing to press: which actions are there depends on the record. */
    protected function skeleton(array $params, string $loading): View
    {
        return $this->view(null, $loading);
    }

    protected function draw(): View
    {
        $block = $this->block();

        if ($block->reference === null) {
            return $this->view($this->make(ActionRenderer::class)->buttons($this->links($block)), null);
        }

        // Read once in this request for every block of the reference that loads here.
        $record = $this->recordOf($block->reference);

        return $this->view($this->actionButtons($record), null);
    }

    protected function actionsFor(Model $record): array
    {
        return $this->make(ActionContent::class)->of($this->block()->answered(), $this->actionPlace());
    }

    protected function recordToActOn(string $id, ?Session $session): ?Model
    {
        $reference = $this->block()->reference;

        if ($reference === null) {
            return null;
        }

        $record = $this->recordOf($reference);

        return $record->id === $id ? $record : null;
    }

    protected function parentOfTheRecords(): null
    {
        return null;
    }

    protected function actionPlace(): string
    {
        return "the block of actions of the page [{$this->pageClass}]";
    }

    /** Its record is read once in a request: it is asked again, in a request of its own. */
    protected function reloadsItselfAfterAnAction(): bool
    {
        return false;
    }

    /**
     * The links of a block with no record. An action acts on a record, so it
     * is refused there.
     *
     * @return list<ActionButtonViewData>
     */
    private function links(ActionsBlock $block): array
    {
        return array_map($this->link(...), $this->make(ActionContent::class)->linksOnly($block->answered(), $this->actionPlace()));
    }

    private function link(LinkAction $link): ActionButtonViewData
    {
        return new ActionButtonViewData($link->label, null, href: $this->make(PageAddresses::class)->of($this->panelOfTheBlock(), new OpenInPage($link->pageClass, $link->values), "The link [{$link->label}] of ".$this->actionPlace()));
    }

    private function view(?Htmlable $buttons, ?string $loading): View
    {
        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::action.block';

        return view($view, ['buttons' => $buttons, 'modal' => $loading === null ? $this->actionModal() : null, 'loading' => $loading]);
    }

    /** The block of actions this component is, asked of its page. */
    private function block(): ActionsBlock
    {
        $block = $this->blockOfThePage();

        if (! $block instanceof ActionsBlock) {
            throw new LogicException("The page [{$this->pageClass}] has no block of actions at the place [{$this->position}] of its blocks any more.");
        }

        return $block;
    }
}
