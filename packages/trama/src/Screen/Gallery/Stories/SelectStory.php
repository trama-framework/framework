<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\AffixPosition;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\GalleryCitySource;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\AffixStyle;

/**
 * @internal
 */
final class SelectStory extends Story
{
    public function __construct(private FieldFactory $field) {}

    public function title(): string
    {
        return 'Select';
    }

    public function description(): string
    {
        return 'One choice from a list: a fixed one, written in the code, or the first page a source answers when the screen is built. A list may be searched, in the browser, with no request.';
    }

    public function cases(): array
    {
        return [
            StoryCase::field('Nothing chosen', fn () => $this->field->select('status')
                ->options(['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived'])),
            StoryCase::field('With a value', fn () => $this->field->select('personType')
                ->options(['person' => 'Person', 'company' => 'Company'])
                ->required()),
            StoryCase::field('With an error and its own placeholder', fn () => $this->field->select('country')
                ->options(['br' => 'Brazil', 'pt' => 'Portugal', 'us' => 'United States'])
                ->placeholder('Choose a country')
                ->required()),
            StoryCase::field('Disabled', fn () => $this->field->select('plan')
                ->options(['solo' => 'Solo', 'team' => 'Team', 'company' => 'Company'])
                ->disabled()),
            StoryCase::field('Searchable', fn () => $this->field->select('language')
                ->options(['go' => 'Go', 'php' => 'PHP', 'python' => 'Python', 'rust' => 'Rust', 'typescript' => 'TypeScript'])
                ->searchable()),
            StoryCase::field('With options from a source, more than it shows: what Trama says of it is in its (i)', fn () => $this->field->select('city')
                ->optionsFrom(GalleryCitySource::class, value: 'id', label: 'name')
                ->searchable()
                ->hint('The cities where Acme has a loom.')),
            StoryCase::field('A long value on one line, ending in an ellipsis, whole in a tooltip', fn () => $this->field->select('repository')
                ->options([
                    'acme/loom' => 'acme/loom',
                    'acme/the-weaving-machine-of-the-north-workshop-and-its-many-threads' => 'acme/the-weaving-machine-of-the-north-workshop-and-its-many-threads',
                ])),
            StoryCase::field('With an icon before the value', fn () => $this->field->select('folder')
                ->options(['inbox' => 'Inbox', 'archive' => 'Archive'])
                ->affix(AffixPosition::Prefix, fn (AffixStyle $affix) => $affix->icon(Icon::Folder))),
        ];
    }

    public function values(): array
    {
        return [
            'status' => null,
            'personType' => 'company',
            'country' => null,
            'plan' => 'team',
            'language' => null,
            'city' => 'porto',
            'repository' => 'acme/the-weaving-machine-of-the-north-workshop-and-its-many-threads',
            'folder' => 'inbox',
        ];
    }

    public function errors(): array
    {
        return ['country' => 'Choose the country of the customer.'];
    }
}
