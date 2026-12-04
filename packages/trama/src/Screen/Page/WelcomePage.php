<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Translation\Translator;
use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;

/**
 * The page a new panel starts with: it says the panel is running and what to
 * do next. It is a page like any other, and shows only where a panel
 * declares it:
 *
 *     $route->page('/', WelcomePage::class)
 *
 * It needs no session, and names nothing of the project. A project puts a
 * page of its own at that address when it has one.
 */
final class WelcomePage extends Page
{
    /** @internal It is built by the framework. */
    public function __construct(private readonly Translator $translator) {}

    /**
     * The title of the page, in the language of the application.
     */
    public function title(DataContext $context): string
    {
        $title = $this->translator->get('trama::layout.welcome.title');

        return is_string($title) ? $title : '';
    }

    /**
     * No blocks: what this page shows is drawn by the framework itself.
     */
    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [];
    }
}
