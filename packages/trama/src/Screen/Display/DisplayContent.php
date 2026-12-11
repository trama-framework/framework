<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use LogicException;
use Trama\Screen\Block\ColumnsBlock;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Page\PageLayout;

/**
 * Reads what the function of a display answered: its values, laid out in
 * columns and sections of the block factory, nested at any depth. Inside a
 * display they hold values, and no block. The function is code of a
 * project: what it answers is checked here, whatever its docblock said.
 *
 * @internal
 */
final readonly class DisplayContent
{
    public function __construct(private PageLayout $layout) {}

    /**
     * The content of a display, checked: values, columns and sections that
     * hold values.
     *
     * @return list<DisplayValue|ColumnsBlock|SectionBlock>
     */
    public function of(mixed $answered, string $pageClass): array
    {
        if (! is_array($answered)) {
            throw self::notValues($pageClass);
        }

        $content = [];

        foreach ($answered as $item) {
            $content[] = $this->checked($item, $pageClass);
        }

        return $content;
    }

    /**
     * Whether a section is anywhere in the content: then the sections are
     * the cards of the display, and it draws no frame of its own.
     *
     * @param  list<DisplayValue|ColumnsBlock|SectionBlock>  $content
     */
    public static function holdsASection(array $content): bool
    {
        foreach ($content as $item) {
            if ($item instanceof SectionBlock) {
                return true;
            }

            /** @var list<DisplayValue|ColumnsBlock|SectionBlock> $inside checked already */
            $inside = $item instanceof ColumnsBlock ? $item->blocks : [];

            if (self::holdsASection($inside)) {
                return true;
            }
        }

        return false;
    }

    private function checked(mixed $item, string $pageClass): DisplayValue|ColumnsBlock|SectionBlock
    {
        if ($item instanceof DisplayValue) {
            return $item;
        }

        if ($item instanceof ColumnsBlock) {
            $this->layout->checkColumns($item, $pageClass, 'value');
            $this->of($item->blocks, $pageClass);

            return $item;
        }

        if ($item instanceof SectionBlock) {
            if ($item->blocks === []) {
                throw new LogicException("A display of the page [{$pageClass}] has the section [{$item->title}] with no value. A section groups at least one value: \$block->section('{$item->title}', [\$display->value(...)]).");
            }

            if ($item->isFlush) {
                throw new LogicException("A display of the page [{$pageClass}] has the section [{$item->title}] written flush(). flush() takes the frame off the blocks a section holds; inside a display a section holds values, which have none: remove flush().");
            }

            $this->of($item->blocks, $pageClass);

            return $item;
        }

        if ($item instanceof PieceBlock) {
            $kind = strtolower((string) preg_replace('/Block$/', '', substr((string) strrchr('\\'.$item::class, '\\'), 1)));

            throw new LogicException("A display of the page [{$pageClass}] holds a {$kind}, a piece of a page. Inside a display, columns and sections hold values, \$display->value(...): place the {$kind} on the page, beside the display.");
        }

        if ($item instanceof TableBlock || $item instanceof DisplayBlock) {
            $kind = $item instanceof TableBlock ? 'table' : 'display';

            throw new LogicException("A display of the page [{$pageClass}] holds a {$kind}. Inside a display, columns and sections hold values, \$display->value(...), and no block: place the {$kind} on the page, beside the display.");
        }

        throw self::notValues($pageClass);
    }

    private static function notValues(string $pageClass): LogicException
    {
        return new LogicException("A display of the page [{$pageClass}] answered something that is not a list of values. Its function returns [\$display->value(...), ...], laid out, when it wants, in \$block->columns([...]) and \$block->section('Title', [...]).");
    }
}
