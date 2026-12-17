<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Trama\Instantiator;
use Trama\Screen\Gallery\CodeHighlighter;
use Trama\Screen\Gallery\GalleryIndex;
use Trama\Screen\Gallery\GalleryStory;
use Trama\Screen\Gallery\Stories\FailedBlockStory;
use Trama\Screen\Gallery\Stories\SelectStory;
use Trama\Screen\Gallery\Stories\TextFieldStory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCode;
use Trama\Tests\Fixtures\PlainPanel;

function everyStory(): array
{
    $stories = [];

    foreach ((new GalleryIndex)->sections() as $section) {
        foreach ($section as $story) {
            $stories[(new GalleryIndex)->slug($story)] = [$story];
        }
    }

    return $stories;
}

it('names a story in an address from its class', function (): void {
    $index = new GalleryIndex;

    expect($index->slug(TextFieldStory::class))->toBe('text-field')
        ->and($index->slug(SelectStory::class))->toBe('select')
        ->and($index->find('text-field'))->toBe(TextFieldStory::class)
        ->and($index->find('nothing'))->toBeNull()
        // The first story of the first section, by name: the gallery opens on it.
        ->and($index->first())->toBe(FailedBlockStory::class);
});

it('keeps the stories of each section in the alphabetical order of the names the menu shows', function (): void {
    $index = new GalleryIndex;

    foreach ($index->sections() as $section => $stories) {
        $names = array_map($index->name(...), $stories);
        $sorted = $names;
        usort($sorted, strcasecmp(...));

        expect($names)->toBe($sorted, "The section [{$section}] is not in alphabetical order.");
    }

    expect(array_keys($index->sections()))->toBe(['Page', 'Table', 'Display', 'Form'])
        ->and(array_map($index->name(...), $index->sections()['Page']))->toBe(['A block that failed', 'Empty state', 'Grid', 'Loading apart', 'Page over another', 'Page pieces', 'Row and stack', 'Tabs']);
});

it('gives every story its own address', function (): void {
    $slugs = array_keys(everyStory());

    expect($slugs)->toBe(array_values(array_unique($slugs)));
});

it('shows every story working, in the panel it is opened in', function (string $story): void {
    // The gallery is opened in a panel: a story may lead to a page of it.
    config(['app.debug' => true]);
    Route::middleware('web')->group(PlainPanel::routes());
    $instance = app(Instantiator::class)->make($story);

    expect($instance)->toBeInstanceOf(Story::class)
        ->and($instance->title())->not->toBe('')
        ->and($instance->description())->not->toBe('')
        ->and($instance->cases())->not->toBe([]);

    Livewire::test(GalleryStory::class, ['story' => (new GalleryIndex)->slug($story), 'panelClass' => PlainPanel::class])
        ->assertOk()
        ->assertSee($instance->title())
        ->assertSee($instance->description())
        ->assertSee('Show code');
})->with(fn () => everyStory());

it('shows under each case the code that drew it', function (string $story): void {
    $instance = app(Instantiator::class)->make($story);
    $reader = new StoryCode;

    foreach ($instance->cases() as $case) {
        $code = $reader->of($case->build);

        expect($code)->not->toBe('')
            ->and($code)->not->toContain('$this')
            ->and($code)->not->toContain('fn ()')
            ->and($code)->not->toContain('StoryCase')
            ->and(substr_count($code, '('))->toBe(substr_count($code, ')'))
            ->and(substr_count($code, '['))->toBe(substr_count($code, ']'))
            ->and($code)->toMatch('/^(\$field|\$column|\$block|\$emptyState|\$nextStep|\[|ApiException::)/');
    }
})->with(fn () => everyStory());

it('shows the code of a chain as a project writes it', function (): void {
    $cases = app(Instantiator::class)->make(TextFieldStory::class)->cases();

    expect((new StoryCode)->of($cases[0]->build))->toBe("\$field->text('name')")
        ->and((new StoryCode)->of($cases[2]->build))->toBe(implode("\n", [
            "\$field->text('company')",
            "    ->label('Company name')",
            "    ->placeholder('Acme Ltd')",
            '    ->required()',
        ]));
});

it('refuses a story that does not exist', function (): void {
    Livewire::test(GalleryStory::class, ['story' => 'nothing']);
})->throws(Exception::class, 'no story named [nothing]');

describe('the address of the gallery', function (): void {
    it('opens on the first story and lists every story by section', function (): void {
        config(['app.debug' => true]);
        Route::middleware('web')->group(PlainPanel::routes());

        $this->get('/admin/_trama/gallery')->assertRedirect('/admin/_trama/gallery/failed-block');

        $this->get('/admin/_trama/gallery/select')
            ->assertOk()
            ->assertSeeInOrder(['Gallery', 'Page', 'A block that failed', 'Table', 'Display', 'Form', 'Checkbox and radio', 'Select', 'Text field'])
            ->assertSee('aria-current="page"', escape: false)
            ->assertSee('fi-panel-admin');

        $this->get('/admin/_trama/gallery/nothing')->assertNotFound();
    });

    it('does not exist outside debug mode', function (): void {
        config(['app.debug' => false]);
        Route::middleware('web')->group(PlainPanel::routes());

        $this->get('/admin/_trama/gallery')->assertNotFound();
        $this->get('/admin/_trama/gallery/select')->assertNotFound();
    });
});

it('colours the code by kind of token, and escapes it', function (): void {
    $html = (string) (new CodeHighlighter)->highlight("\$field->text('<b>')->required()");

    expect($html)
        ->toContain('<span class="trama-code-variable">$field</span>')
        ->toContain('<span class="trama-code-method">text</span>')
        ->toContain('<span class="trama-code-method">required</span>')
        ->toContain('<span class="trama-code-string">&#039;&lt;b&gt;&#039;</span>')
        ->not->toContain('<b>')
        ->and(strip_tags(html_entity_decode($html, ENT_QUOTES)))->toBe("\$field->text('')->required()");
});

it('folds a group of the sidebar and marks the story being shown', function (): void {
    config(['app.debug' => true]);
    Route::middleware('web')->group(PlainPanel::routes());

    $this->get('/admin/_trama/gallery/select')
        ->assertSee('fi-sidebar-group fi-collapsible', escape: false)
        ->assertSee('toggleCollapsedGroup', escape: false)
        ->assertSee('fi-sidebar-item fi-sidebar-item-has-url fi-active', escape: false);
});

it('draws the story of a form with the code of a panel: empty, from a record, its skeleton, with errors, and its notifications', function (): void {
    $html = Livewire::test(GalleryStory::class, ['story' => 'form'])->html();

    // Empty, and from a record: each field from the property of its name.
    expect($html)->toContain('class="trama-form"', 'id="case0-name"', 'wire:model="typed.0.name"', 'Create and add another', 'trama-form-cancel')
        ->and($html)->toContain('id="case1-name"', 'wire:model="typed.1.name"')
        // Its skeleton: the form itself, busy, out of reach, its fields disabled.
        ->and($html)->toContain('class="trama-form-block trama-skeleton"', 'aria-busy="true"')
        // The messages an API wrote, under their fields: one in a paragraph, several in a list.
        ->and($html)->toContain('Another city already has this name.', 'id="case3-name-error"', 'aria-describedby="case3-id-error"', 'The id cannot be changed once a city has districts.')
        // The notifications are the ones of the panel: the event a form sends, with what a person is told of each failure.
        ->and($html)->toContain('trama-notify', 'City saved.', 'Someone else changed this city.', 'Something went wrong.', 'If you need help, quote the code')
        // The technical message is in the code the case shows, and nowhere in what a person is told.
        ->and(substr_count($html, 'SQLSTATE'))->toBe(1);
});

it('starts a form of the gallery from its record, and keeps what is typed in it', function (): void {
    $story = Livewire::test(GalleryStory::class, ['story' => 'form']);

    expect($story->get('typed')[1])->toBe(['name' => 'Lisbon', 'id' => 'lisbon']);

    $story->set('typed.1.name', 'Porto')->call('submit', 0);

    expect($story->get('typed')[1]['name'])->toBe('Porto');
});
