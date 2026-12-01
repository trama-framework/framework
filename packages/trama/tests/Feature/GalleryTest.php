<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Trama\Instantiator;
use Trama\Screen\Gallery\CodeHighlighter;
use Trama\Screen\Gallery\GalleryIndex;
use Trama\Screen\Gallery\GalleryStory;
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
        ->and($index->first())->toBe(TextFieldStory::class);
});

it('gives every story its own address', function (): void {
    $slugs = array_keys(everyStory());

    expect($slugs)->toBe(array_values(array_unique($slugs)));
});

it('shows every story working', function (string $story): void {
    $instance = app(Instantiator::class)->make($story);

    expect($instance)->toBeInstanceOf(Story::class)
        ->and($instance->title())->not->toBe('')
        ->and($instance->description())->not->toBe('')
        ->and($instance->cases())->not->toBe([]);

    Livewire::test(GalleryStory::class, ['story' => (new GalleryIndex)->slug($story)])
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
            ->and($code)->toMatch('/^(\$field|\$column|\[)/');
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

        $this->get('/admin/_trama/gallery')->assertRedirect('/admin/_trama/gallery/text-field');

        $this->get('/admin/_trama/gallery/select')
            ->assertOk()
            ->assertSeeInOrder(['Gallery', 'Fields', 'Text field', 'Select', 'Table'])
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

describe('the page of a panel with no pages', function (): void {
    it('welcomes whoever builds the panel, in debug mode', function (): void {
        config(['app.debug' => true]);
        Route::middleware('web')->group(PlainPanel::routes());

        $this->get('/admin')
            ->assertOk()
            ->assertSee('The loom is set.')
            ->assertSee('https://trama-framework.github.io/docs/"', escape: false)
            ->assertSee('/admin/_trama/gallery"', escape: false)
            ->assertSee('https://github.com/trama-framework/framework')
            ->assertSee(PlainPanel::class)
            ->assertSee('Trama\Screen\Theme\TramaTheme');
    });

    it('speaks the language of the application', function (): void {
        config(['app.debug' => true]);
        app()->setLocale('pt_BR');
        Route::middleware('web')->group(PlainPanel::routes());

        $this->get('/admin')
            ->assertSee('O tear está pronto.')
            ->assertSee('https://trama-framework.github.io/docs/pt-br/"', escape: false);
    });

    it('tells a visitor nothing about the project outside debug mode', function (): void {
        config(['app.debug' => false]);
        Route::middleware('web')->group(PlainPanel::routes());

        $this->get('/admin')
            ->assertOk()
            ->assertSee('This panel has no pages yet')
            ->assertDontSee('The loom is set.')
            ->assertDontSee(PlainPanel::class)
            ->assertDontSee('_trama/gallery');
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

it('draws no sidebar for a panel that has nothing to navigate', function (): void {
    config(['app.debug' => true]);
    Route::middleware('web')->group(PlainPanel::routes());

    $this->get('/admin')
        ->assertDontSee('fi-main-sidebar')
        ->assertDontSee('fi-body-has-navigation')
        ->assertDontSee('fi-topbar-open-sidebar-btn');
});
