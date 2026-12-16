<?php

declare(strict_types=1);

namespace App\Panels;

use App\GitHub\Dashboard\DashboardPage;
use App\GitHub\GitHubAuthenticator;
use App\GitHub\Issues\IssueListPage;
use App\GitHub\Repositories\RepositoryListPage;
use App\GitHub\Repositories\RepositoryPage;
use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;

/**
 * A panel over the REST API of GitHub: an API that was not written for
 * Trama. Whoever opens it signs in on GitHub and sees what their own account
 * sees there. Everything of GitHub is in App\GitHub: a contract, an
 * authenticator, and a source and a table for each list.
 */
final class GitHubPanel extends Panel
{
    public function path(): string
    {
        return '/github';
    }

    public function name(): string
    {
        return 'GitHub';
    }

    public function authenticator(): string
    {
        return GitHubAuthenticator::class;
    }

    public function middleware(): array
    {
        return [
            RequireSession::class,
        ];
    }

    public function plugins(): array
    {
        return [
            DebugPlugin::class,
        ];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', DashboardPage::class),
            $route->page('/repositories', RepositoryListPage::class),
            $route->page('/repositories/{owner}/{name}', RepositoryPage::class),
            $route->page('/issues', IssueListPage::class),
        ];
    }

    public function menu(MenuFactory $menu): array
    {
        return [
            $menu->item('Dashboard', DashboardPage::class)->icon(Icon::Squares2x2),
            $menu->item('Repositories', RepositoryListPage::class)->icon(Icon::FolderOpen),
            $menu->item('Issues', IssueListPage::class)->icon(Icon::ChatBubbleLeftRight),
        ];
    }
}
