<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

/**
 * What the view of a head receives for a title: its text, its icon drawn,
 * and its description.
 *
 * @internal
 */
final readonly class TitleViewData
{
    /**
     * @param  string  $icon  the icon drawn, or the empty text
     * @param  string  $classes  the classes of its text: its size, colour, weight and alignment, on each screen
     */
    public function __construct(
        public string $text,
        public string $icon = '',
        public ?string $description = null,
        public string $classes = '',
    ) {}

    /**
     * As a component that loads apart keeps it, in its state.
     *
     * @return array{text: string, icon: string, description: ?string, classes: string}
     */
    public function toArray(): array
    {
        return ['text' => $this->text, 'icon' => $this->icon, 'description' => $this->description, 'classes' => $this->classes];
    }

    /**
     * From the state of a component that loads apart; null for none, or for
     * anything else.
     */
    public static function fromArray(mixed $title): ?self
    {
        if (! is_array($title) || ! is_string($title['text'] ?? null)) {
            return null;
        }

        $description = $title['description'] ?? null;

        $classes = $title['classes'] ?? '';

        return new self($title['text'], is_string($title['icon'] ?? null) ? $title['icon'] : '', is_string($description) ? $description : null, is_string($classes) ? $classes : '');
    }
}
