<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use Illuminate\Contracts\Support\Htmlable;
use LogicException;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\NextStep\PageAddresses;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Table\ServerCall;

/**
 * The buttons of the actions of one record, each that is visible for it,
 * in the order written: an action asks the server by the id of the record
 * and its name, a link opens its page. The one drawing of them, in a row of
 * a table, in a block of actions and in the gallery.
 *
 * @internal
 */
final readonly class ActionButtons
{
    public function __construct(
        private ActionContent $content,
        private ActionRenderer $renderer,
        private IconRenderer $icons,
        private PageAddresses $addresses,
    ) {}

    /**
     * @param  list<UsedAction|LinkAction>  $actions  checked already
     * @param  DataContext<Model>  $context  the context of the record: what visible(), label() and icon() read
     * @param  ?class-string<Panel>  $panelClass  the panel a link finds the address of its page in; null outside a panel, where a link is refused
     * @param  string  $place  the place, as a refusal says it
     * @return ?Htmlable null when no button is there
     */
    public function of(array $actions, DataContext $context, string $id, ?string $panelClass, string $place): ?Htmlable
    {
        $buttons = [];

        foreach ($actions as $used) {
            if ($used instanceof LinkAction) {
                if ($panelClass === null) {
                    throw new LogicException("The link [{$used->label}] of {$place} is drawn outside a panel, where its page has no address.");
                }

                $buttons[] = new ActionButtonViewData($used->label, null, href: $this->addresses->of($panelClass, new OpenInPage($used->pageClass, $used->values), "The link [{$used->label}] of {$place}"));

                continue;
            }

            $action = $this->content->instance($used);

            if (! $action->visible($context)) {
                continue;
            }

            $icon = $action->icon($context);

            $buttons[] = new ActionButtonViewData(
                label: $action->label($context),
                icon: $icon === null ? null : $this->icons->render($icon, IconSize::Small, 'fi-icon'),
                call: new ServerCall('startAction', $id, ActionContent::nameOf($used)),
            );
        }

        return $buttons === [] ? null : $this->renderer->buttons($buttons);
    }
}
