<?php

declare(strict_types=1);

namespace Trama\Screen\NextStep;

use Trama\Screen\Page\Page;

/**
 * Builds the next step: what the screen does after an interaction, such as
 * a click on a row of a table or the submit of a form. It arrives as an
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
     * Goes to the previous screen, as the back button of the browser does.
     * It is what the cancel of a form does.
     */
    public function back(): Back
    {
        return new Back;
    }

    /**
     * Stays where it is: nothing opens. After a click on a row nothing is
     * fetched; after the submit of a form, the form reloads, and the blocks
     * the step names with it.
     */
    public function doNothing(): DoNothing
    {
        return new DoNothing;
    }
}
