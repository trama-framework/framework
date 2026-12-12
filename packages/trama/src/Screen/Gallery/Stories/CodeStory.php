<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Grammar;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Size;

/**
 * @internal
 */
final class CodeStory extends Story
{
    public function __construct(private DisplayFactory $display) {}

    public function title(): string
    {
        return 'Code';
    }

    public function description(): string
    {
        return 'A text drawn as it is written, in a monospaced box that keeps its spaces and its lines, such as the body of a request or a payload. With grammar(), its words are coloured as its language colours them, in the light theme and in the dark one; the colours are worked out on the server, so nothing is added to the page in the browser. Without it, the text is drawn as it is written. A long line, and a long text past a height, scroll inside the box.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('A payload coloured as JSON', fn () => [
                $this->display->code(json_encode([
                    'id' => 1042,
                    'customer' => 'Acme Ltd',
                    'paid' => true,
                    'total' => 1204.5,
                    'note' => null,
                ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))->grammar(Grammar::Json)->label('Payload'),
            ]),
            StoryCase::display('A query coloured as SQL', fn () => [
                $this->display->code("SELECT id, name, city\nFROM customers\nWHERE blocked = false\n  AND created_at >= '2026-01-01'\nORDER BY name\nLIMIT 25;")->grammar(Grammar::Sql)->label('Query'),
            ]),
            StoryCase::display('A payload with no grammar, as it is written, whose last line is longer than the box and scrolls inside it', fn () => [
                $this->display->code(json_encode([
                    'id' => 1042,
                    'customer' => 'Acme Ltd',
                    'lines' => [['sku' => 'LOOM-01', 'quantity' => 2]],
                    'note' => 'A long line that goes on past the width of the box, so that it scrolls inside it and the page keeps its width',
                ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))->label('Payload'),
            ]),
            StoryCase::display('A small command, its label read and not seen', fn () => [
                $this->display->code('make check')->grammar(Grammar::Shell)->size(Size::Small)->label('Command', fn (LabelStyle $label) => $label->hide()),
            ]),
            StoryCase::display('Code that is missing keeps its label and a dash', fn () => [
                $this->display->code(null)->label('Payload'),
            ]),
            StoryCase::displaySkeleton('In a display that loads: a grey bar under the label', fn (?GalleryCity $city) => [
                $this->display->code($city?->name)->label('Payload'),
            ]),
        ];
    }
}
