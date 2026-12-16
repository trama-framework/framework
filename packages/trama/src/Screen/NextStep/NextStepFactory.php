<?php

declare(strict_types=1);

namespace Trama\Screen\NextStep;

use Trama\Screen\Page\Page;

/**
 * Builds the next step: what the screen does after an interaction, such as
 * a click on a row of a table. It arrives as an argument of the method that
 * answers one, and the return type of that method says which steps it may
 * answer.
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
     * Stays where it is: nothing opens and nothing is fetched.
     */
    public function doNothing(): DoNothing
    {
        return new DoNothing;
    }
}
