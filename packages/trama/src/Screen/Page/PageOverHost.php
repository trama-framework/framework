<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use LogicException;
use Trama\Screen\Block\FormBlockComponent;
use Trama\Screen\Block\PageOverComponent;
use Trama\Screen\Panel\Panel;

/**
 * Where a page opened over another stands, on every page of a panel: empty
 * until a step opens a page over this one, and empty again when it closes.
 *
 * It opens only what the server signed (PageOver): a page of this panel,
 * with the values of its address, and how it is shown. It runs nothing of a
 * project: the page it opens is a component of its own, guarded by the
 * middleware of that page, and each block of it by the same.
 *
 * @internal
 */
final class PageOverHost extends Component
{
    public const string NAME = 'trama-page-over-host';

    /** @var class-string<Panel>|'' */
    #[Locked]
    public string $panelClass = '';

    /** The page open over this one, as the server signed it, or the empty text when none is. */
    #[Locked]
    public string $opened = '';

    /** Counts the pages opened here: each is a component of its own, never the one before. */
    #[Locked]
    public int $times = 0;

    private PageOver $over;

    public function boot(PageOver $over): void
    {
        $this->over = $over;
    }

    /** @param  class-string<Panel>  $panelClass */
    public function mount(string $panelClass): void
    {
        $this->panelClass = $panelClass;
    }

    /** @return array<string, string> */
    protected function getListeners(): array
    {
        return [
            FormBlockComponent::OPEN_OVER_EVENT => 'open',
            FormBlockComponent::CLOSE_OVER_EVENT => 'close',
        ];
    }

    /**
     * Opens a page over this one. What is not a text the server signed for
     * this panel opens nothing.
     *
     * @internal Called by Livewire.
     */
    public function open(mixed $over = null): void
    {
        if ($this->over->open($over, $this->panel()) === null || ! is_string($over)) {
            return;
        }

        $this->opened = $over;
        $this->times++;
    }

    /**
     * Closes the page open over this one.
     *
     * @internal Called by Livewire.
     */
    public function close(): void
    {
        $this->opened = '';
    }

    public function render(): View
    {
        $opened = $this->opened === '' ? null : $this->over->open($this->opened, $this->panel());

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::page.over-host';

        return view($view, [
            'over' => $opened === null ? null : [
                'component' => PageOverComponent::NAME,
                'parameters' => ['panelClass' => $this->panel(), 'pageClass' => $opened['page'], 'routeValues' => $opened['values'], 'slideOver' => $opened['slideOver'], 'opener' => $opened['opener'], 'address' => $opened['address']],
                'key' => 'over-'.$this->times,
            ],
        ]);
    }

    /** @return class-string<Panel> */
    private function panel(): string
    {
        if (! is_subclass_of($this->panelClass, Panel::class)) {
            throw new LogicException('The place of a page opened over another was started without its panel.');
        }

        return $this->panelClass;
    }
}
