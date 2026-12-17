<?php

declare(strict_types=1);

namespace Trama\Screen\NextStep;

use Trama\Screen\Page\Page;

/**
 * Builds the next step: what the screen does after an interaction, such as
 * a click on a row of a table, the submit of a form or an action. It arrives as an
 * argument of the method that answers one, and the return type of that
 * method says which steps it may answer. Every step may say a notification,
 * with ->notify('text'), and, after a submit that stays on the page, what
 * reloads, with ->reloadBlocks([...]) or ->reloadPage().
 */
final readonly class NextStepFactory
{
    /**
     * Opens a page of the panel. The values of its address are written each
     * by its name, the name its route has between braces: for the route
     * "/repositories/{owner}/{name}", openInPage(RepositoryPage::class,
     * owner: 'acme', name: 'loom'), and the page reads them with
     * $context->route('owner'). A page whose route has no name between
     * braces takes no value. The names are checked when the step is taken: a
     * name missing, a name the route does not have, or a page the panel
     * registered in no route is refused with the names of the route.
     *
     * @param  class-string<Page>  $page
     */
    public function openInPage(string $page, string ...$values): OpenInPage
    {
        return new OpenInPage($page, $values);
    }

    /**
     * Opens a page of the panel in a modal, over the page that is there: the
     * same page class, with its title and its blocks, each loading apart as
     * on a page. The values of its address are written by name, as for
     * openInPage(). Closing it gives the focus back to what opened it. The
     * address of the browser stays the one of the page under it.
     *
     * @param  class-string<Page>  $page
     */
    public function openInModal(string $page, string ...$values): OpenInModal
    {
        return new OpenInModal($page, $values);
    }

    /**
     * Opens a page of the panel in a panel that slides in from the side,
     * over the page that is there: the same page class, with its title and
     * its blocks, each loading apart as on a page. The values of its address
     * are written by name, as for openInPage(). Closing it gives the focus
     * back to what opened it. The address of the browser stays the one of
     * the page under it, and the panel has a link to the page itself.
     *
     * @param  class-string<Page>  $page
     */
    public function openInSlideOver(string $page, string ...$values): OpenInSlideOver
    {
        return new OpenInSlideOver($page, $values);
    }

    /**
     * Goes to the previous screen, as the back button of the browser does,
     * or to the home of the panel when the tab came from no page of this
     * site. In a page opened over another, it closes that page. It is what
     * the cancel of a form does.
     */
    public function back(): Back
    {
        return new Back;
    }

    /**
     * Stays where it is: nothing opens. After a click on a row nothing is
     * fetched; after the submit of a form or an action, the block it came
     * from reloads, and the blocks the step names with it.
     */
    public function doNothing(): DoNothing
    {
        return new DoNothing;
    }
}
