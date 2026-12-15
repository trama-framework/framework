<?php

declare(strict_types=1);

namespace App\GitHub\Dashboard;

use Trama\Screen\Part\LabelStyle;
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
 * On a wide screen, the first row: the account at the left (its avatar at
 * the left of its name, then its login and since when it is on GitHub), and
 * at its right, one under the other, the numbers of its activity counted by
 * the search of GitHub (open pull requests, reviews asked of it, commits of
 * the last seven days) and the numbers of the account; in a grid of three,
 * the account one column, and the two, which take two. A display draws no
 * box: in each, a section is the box and has the columns, and the account
 * has a second one inside it, for its login and since when. Under them: the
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
                    // The avatar of the account, as wide as its column, at the left of its name, in a section of three columns: the avatar in one column, the name over two.
                    // The section says no horizontal alignment, so each item fills its cell, and the whole width of the avatar is the one of its column.
                    // With no picture, the initials of the name at that size. The name large on a phone, extra large from a large screen.
                    // The section is the box of the card. Its login and since when stand in a section of their own inside it, the whole row: two columns, each in the center of its half.
                    $display->section([
                        $display->avatar($account?->avatarUrl, $account->name ?? '')->width('100%'),
                        $display->text($account->name ?? '')->size(Size::Large)->size(Size::ExtraLarge, from: Screen::Large)->weight(Weight::Normal)->span(2)->horizontalAlignment(HorizontalAlignment::Left),
                        $display->section([
                            $display->text($account?->login)->color(Color::Muted)->label('Login'),
                            $display->text($account?->since)->color(Color::Muted)->label('Since'),
                        ])->spanFull()->columns(2)->horizontalAlignment(HorizontalAlignment::Center),
                    ])->columns(3)->verticalAlignment(VerticalAlignment::Center),
                ])->record($account),
                $block->stack([
                    // The numbers of the activity, each a search of GitHub: the number first, its label under it.
                    // The section is the box: the display stretches it to the height it shares, and the section centers its numbers in it.
                    $block->display(fn (DisplayFactory $display, ?Activity $activity): array => [
                        $display->section([
                            $display->text($activity === null ? null : (string) $activity->openPullRequests)->size(Size::ExtraLarge)
                                ->label('Open pull requests', fn (LabelStyle $label) => $label->below())->color(Color::Warning),
                            $display->text($activity === null ? null : (string) $activity->reviewsAskedOfMe)->size(Size::ExtraLarge)
                                ->color($activity !== null && $activity->reviewsAskedOfMe > 0 ? Color::Warning : Color::Default)
                                ->label('Reviews asked of me', fn (LabelStyle $label) => $label->below()),
                            $display->text($activity === null ? null : (string) $activity->commitsInSevenDays)->size(Size::ExtraLarge)
                                ->label('Commits in 7 days', fn (LabelStyle $label) => $label->below())->color(Color::Info),
                        ])->columns(3, from: Screen::Small)->horizontalAlignment(HorizontalAlignment::Center)->verticalAlignment(VerticalAlignment::Center),
                    ])->record(ActivitySource::class, 'me')->verticalAlignment(VerticalAlignment::Stretch),
                    $block->display(fn (DisplayFactory $display, ?Account $account): array => [
                        $display->section([
                            $display->text($account === null ? null : (string) $account->publicRepositories)->size(Size::ExtraLarge)
                                ->label('Public repositories', fn (LabelStyle $label) => $label->below())->color(Color::Muted),
                            $display->text($account === null ? null : (string) $account->followers)->size(Size::ExtraLarge)
                                ->label('Followers', fn (LabelStyle $label) => $label->below())->color(Color::Muted),
                            $display->text($account === null ? null : (string) $account->following)->size(Size::ExtraLarge)
                                ->label('Following', fn (LabelStyle $label) => $label->below())->color(Color::Muted),
                        ])->columns(3, from: Screen::Small)->horizontalAlignment(HorizontalAlignment::Center)->verticalAlignment(VerticalAlignment::Center),
                    ])->record($account)->verticalAlignment(VerticalAlignment::Stretch),
                ])->span(2, from: Screen::Medium),
            ])->columns(3, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Stretch),
            $block->grid([
                $block->section([$block->table(RecentRepositoryTable::class)])->title('Repositories in sight')->flush()->span(3, from: Screen::Medium),
                $block->section([$block->table(OrganisationTable::class)])->title('Organisations')->flush()->span(2, from: Screen::Medium),
            ])->columns(5, from: Screen::Medium),
            $block->grid([
                $block->section([$block->table(CommitTable::class)])->title('Commits')->flush(),
                $block->section([$block->table(PullRequestTable::class)])->title('Pull requests')->flush(),
            ])->columns(2, from: Screen::Medium),
        ];
    }
}
