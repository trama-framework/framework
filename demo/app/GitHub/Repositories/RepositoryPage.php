<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;
use Trama\Screen\Screen;

/**
 * One repository, at /repositories/{owner}/{name}. Its title is written
 * from its address, so the page draws at once and reads nothing to do so.
 * Its record is a reference built from that address, read with
 * GET /repos/{owner}/{name} when its display is seen. Its README, in
 * Markdown, is a block of its own, read when it is seen.
 */
final class RepositoryPage extends Page
{
    public function title(DataContext $context): string
    {
        return $context->route('owner').'/'.$context->route('name');
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        $fullName = $context->route('owner').'/'.$context->route('name');
        $repository = $block->record(RepositorySource::class, $fullName);

        return [
            $block->display(fn (DisplayFactory $display, ?Repository $repository): array => [
                // The section is the box, and has the columns: the name and what it is the whole row, then four values side by side.
                $display->section([
                    // Its page on GitHub, in a new tab: an address of another site. While it loads, or with no address, a text.
                    $display->text($repository?->name)->link($repository?->htmlUrl)->label('Name')->spanFull(),
                    $display->text($repository?->description)->label('Description')->spanFull(),
                    $display->text($repository?->language)->label('Language'),
                    // GitHub writes "public" and "private": a private one stands out.
                    $display->badge($repository === null ? null : ucfirst($repository->visibility))
                        ->color($repository?->visibility === 'public' ? Color::Success : Color::Warning)
                        ->label('Visibility'),
                    $display->number($repository?->stars)->label('Stars'),
                    // As GitHub says it, "2 days ago", the whole date on the pointer.
                    $display->dateTime($repository?->pushedAt)->relative()->label('Last push'),
                ])->columns(2, from: Screen::Small)->columns(4, from: Screen::Large),
            ])->record($repository),
            $block->display(fn (DisplayFactory $display, ?Readme $readme): array => [
                $display->section([$display->markdown($readme?->text)])->title('README'),
            ])->record($block->record(ReadmeSource::class, $fullName)),
        ];
    }
}
