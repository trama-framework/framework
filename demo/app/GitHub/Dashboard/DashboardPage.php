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
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Page\Page;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/**
 * What the account sees on GitHub, at a glance: who it is and its numbers,
 * the repositories pushed to last, its organisations, and its latest commits
 * and pull requests in every repository, found by the search of GitHub. Each
 * part reads GitHub on its own, when it is seen, and fails alone.
 *
 * Who the account is and its numbers are one display, read with one call: two
 * cards side by side, two to three, of the same height: the account (its name
 * with its avatar, its login and since when it is on GitHub) and its numbers,
 * every value in the center of its room but the name.
 *
 * On a wide screen, under them: the repositories and the organisations side
 * by side, three to two; the commits and the pull requests side by side,
 * half and half. Every section of the page holds its block flush. On a phone
 * everything stacks in that order.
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
            // One display of the account, one call to GET /user: who it is and its numbers, in two cards side by side, of the same height.
            $block->display(fn (DisplayFactory $display, ?Account $account): array => [
                $block->columns([
                    $block->section('Account', [
                        $block->columns([
                            $display->value('Signed in as', $account?->name )->avatar($account?->avatarUrl)->size(Size::Medium)->weight(Weight::Bold),
                            $display->value('Login', $account?->login)->color(Color::Muted)->horizontalAlignment(HorizontalAlignment::Center),
                            $display->value('Since', $account?->since)->color(Color::Muted)->horizontalAlignment(HorizontalAlignment::Center),
                        ])->widths([2, 1, 1]),
                    ]),
                    $block->section('Numbers', [
                        $display->value('Public repositories', $account === null ? null : (string) $account->publicRepositories)->size(Size::Large)->horizontalAlignment(HorizontalAlignment::Center),
                        $display->value('Followers', $account === null ? null : (string) $account->followers)->size(Size::Large)->horizontalAlignment(HorizontalAlignment::Center),
                        $display->value('Following', $account === null ? null : (string) $account->following)->size(Size::Large)->horizontalAlignment(HorizontalAlignment::Center),
                    ]),
                ])->widths([2, 3])->stretch(),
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
