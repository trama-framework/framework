<?php

declare(strict_types=1);

namespace App\GitHub\Dashboard;

use App\GitHub\Account\Account;
use App\GitHub\Account\AccountSource;
use App\GitHub\Commits\CommitTable;
use App\GitHub\Organisations\OrganisationTable;
use App\GitHub\PullRequests\PullRequestTable;
use App\GitHub\Repositories\RecentRepositoryTable;
use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/**
 * What the account sees on GitHub, at a glance: who it is and its numbers,
 * the repositories pushed to last, its organisations, and the latest commits
 * and pull requests of a repository it chooses. Each part reads GitHub on its
 * own, when it is seen, and fails alone.
 *
 * On a wide screen: who the account is and its numbers across, the name with
 * the room of two values, so it has a line; the repositories and
 * the organisations side by side, three to two; the commits and the pull
 * requests side by side, half and half. Every section holds its block flush.
 * On a phone everything stacks in that order.
 */
final class DashboardPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Dashboard';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            // One display of the account, one call: the name takes the room of two values, for a line of its own.
            $block->display(fn (DisplayFactory $display, ?Account $account): array => [
                $display->value('Signed in as', $account?->name)->avatar($account?->avatarUrl)->size(Size::Large)->weight(Weight::Bold)->wide(),
                $display->value('Login', $account?->login)->color(Color::Muted),
                $display->value('Public repositories', $account === null ? null : (string) $account->publicRepositories)->size(Size::ExtraLarge),
                $display->value('Followers', $account === null ? null : (string) $account->followers)->size(Size::ExtraLarge),
                $display->value('Following', $account === null ? null : (string) $account->following)->size(Size::ExtraLarge),
                $display->value('On GitHub since', $account?->since)->color(Color::Muted),
            ])->record(AccountSource::class, 'me'),
            $block->columns([
                $block->section('Repositories in sight', [$block->table(RecentRepositoryTable::class)])->flush(),
                $block->section('Organisations', [$block->table(OrganisationTable::class)])->flush(),
            ])->widths([3, 2]),
            $block->columns([
                $block->section('Commits', [$block->table(CommitTable::class)])->flush(),
                $block->section('Pull requests', [$block->table(PullRequestTable::class)])->flush(),
            ]),
        ];
    }
}
