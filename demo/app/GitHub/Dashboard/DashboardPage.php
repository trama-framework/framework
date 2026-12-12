<?php

declare(strict_types=1);

namespace App\GitHub\Dashboard;

use App\GitHub\Account\Account;
use App\GitHub\Account\AccountSource;
use App\GitHub\Activity\Activity;
use App\GitHub\Activity\ActivitySource;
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
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;
use Trama\Screen\Screen;

/**
 * What the account sees on GitHub, at a glance. Each part reads GitHub when it
 * is seen, and fails alone; the two parts of the account read it once, with
 * GET /user, through one reference, and load together.
 *
 * On a wide screen, the first row: the account at the left (its avatar, and
 * its name under it, in the center, then its login and since when it is on
 * GitHub), and at its right, one under the other, the numbers of its
 * activity counted by the search of GitHub (open pull requests, reviews
 * asked of it, commits of the last seven days) and the numbers of the
 * account; in a grid of three, the account one
 * column and as tall as the two, which take two. Under them: the
 * repositories and the organisations side by side, three to two; the
 * commits and the pull requests side by side, half and half. Every section
 * of the page holds its block flush. Each grid follows the screen: under the
 * screen its columns are written from, it stacks, in the written order.
 */
final class DashboardPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Dashboard';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        // The account, read once, with GET /user, for the two displays that show it.
        $account = $block->record(AccountSource::class, 'me');

        return [
            // A grid of three: the account at the left, and at its right, two columns wide, the numbers of the activity
            // and the numbers of the account, one under the other; the account as tall as the two.
            $block->grid([
                $block->display(fn (DisplayFactory $display, ?Account $account): array => [
                    // The avatar on top and the name under it, both in the center. The name large on a phone, extra large from a large screen.
                    $display->stack([
                        $display->avatar($account?->avatarUrl, $account->name ?? '')->size(Size::ExtraLarge),
                        $display->text($account->name ?? '')->size(Size::Large)->size(Size::ExtraLarge, from: Screen::Large)->weight(Weight::Bold),
                    ])->horizontalAlignment(HorizontalAlignment::Center)->gap(Size::Small),
                    $display->separator()->spacing(Size::Medium),
                    $display->grid([
                        $display->value('Login', $account?->login)->color(Color::Muted)->horizontalAlignment(HorizontalAlignment::Center),
                        $display->value('Since', $account?->since)->color(Color::Muted)->horizontalAlignment(HorizontalAlignment::Center),
                    ])->columns(2),
                ])->record($account),
                $block->stack([
                    // The numbers of the activity, each a search of GitHub: the number first, its label under it.
                    $block->display(fn (DisplayFactory $display, ?Activity $activity): array => [
                        $display->grid([
                            $display->value('Open pull requests', $activity === null ? null : (string) $activity->openPullRequests)->size(Size::ExtraLarge)->labelBelow()->horizontalAlignment(HorizontalAlignment::Center),
                            $display->value('Reviews asked of me', $activity === null ? null : (string) $activity->reviewsAskedOfMe)->size(Size::ExtraLarge)->labelBelow()
                                ->color($activity !== null && $activity->reviewsAskedOfMe > 0 ? Color::Warning : Color::Default)->horizontalAlignment(HorizontalAlignment::Center),
                            $display->value('Commits in 7 days', $activity === null ? null : (string) $activity->commitsInSevenDays)->size(Size::ExtraLarge)->labelBelow()->horizontalAlignment(HorizontalAlignment::Center),
                        ])->columns(3, from: Screen::Small),
                    ])->record(ActivitySource::class, 'me')->verticalAlignment(VerticalAlignment::Center),
                    $block->display(fn (DisplayFactory $display, ?Account $account): array => [
                        $display->grid([
                            $display->value('Public repositories', $account === null ? null : (string) $account->publicRepositories)->size(Size::ExtraLarge)->horizontalAlignment(HorizontalAlignment::Center)->labelBelow(),
                            $display->value('Followers', $account === null ? null : (string) $account->followers)->size(Size::ExtraLarge)->horizontalAlignment(HorizontalAlignment::Center)->labelBelow(),
                            $display->value('Following', $account === null ? null : (string) $account->following)->size(Size::ExtraLarge)->horizontalAlignment(HorizontalAlignment::Center)->labelBelow(),
                        ])->columns(3, from: Screen::Small),
                    ])->record($account)->verticalAlignment(VerticalAlignment::Center),
                ])->span(2, from: Screen::Medium),
            ])->columns(3, from: Screen::Medium)->stretch(),
            $block->grid([
                $block->section('Repositories in sight', [$block->table(RecentRepositoryTable::class)])->flush()->span(3, from: Screen::Medium),
                $block->section('Organisations', [$block->table(OrganisationTable::class)])->flush()->span(2, from: Screen::Medium),
            ])->columns(5, from: Screen::Medium),
            $block->grid([
                $block->section('Commits', [$block->table(CommitTable::class)])->flush(),
                $block->section('Pull requests', [$block->table(PullRequestTable::class)])->flush(),
            ]),
        ];
    }
}
