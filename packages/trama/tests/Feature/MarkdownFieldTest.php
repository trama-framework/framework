<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Trama\Data\DataContext;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\Piece\MarkdownHtml;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Layout\LayoutPanel;

/*
 * The field of Markdown: tabs, Write with a text area and Preview with the
 * text as the panel will show it, asked of the server by the field. What is
 * sent is the text as written; after a validation error the field opens on
 * Write, with its message.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(LayoutPanel::routes());

    test()->post('/layout/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();
});

afterEach(function (): void {
    Http::swap(new Factory);
    DemoApi::reset();
});

/** A page with one form that starts empty, a field of Markdown in it, whose submit hands what it received to $seen. */
function aFormWithMarkdown(?DataContext &$seen = null): string
{
    config()->set('layout-blocks', static function (BlockFactory $block) use (&$seen): array {
        return [
            $block->form(fn (FieldFactory $field): array => [
                $field->markdown('notes')->required()->placeholder('Leave a comment')->rows(6),
            ])->actions(function (ActionFactory $action) use (&$seen): array {
                return [$action->submit('Comment', function (DataContext $context, NextStepFactory $nextStep) use (&$seen) {
                    $seen = $context;

                    return $nextStep->doNothing();
                })];
            }),
        ];
    });

    return (string) test()->get('/layout/any')->assertOk()->getContent();
}

/** The state of the first form of a page, as the browser holds it. */
function theMarkdownForm(string $html): string
{
    preg_match('/wire:snapshot="([^"]+)"/', $html, $found);

    return html_entity_decode($found[1], ENT_QUOTES);
}

/** A call of the browser to the form: what was typed, and one method with its arguments. */
function calledOnTheForm(string $snapshot, array $typed, string $method, array $params): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => $typed === [] ? (object) [] : $typed, 'calls' => [['method' => $method, 'params' => $params]]]],
    ], ['X-Livewire' => '1']);
}

it('draws its label and its tabs, Write open with its text area bound to the form, and Preview closed', function (): void {
    $html = aFormWithMarkdown();

    expect($html)->toContain('<label for="form0-notes" class="fi-fo-field-label">')
        ->toContain('<span class="fi-tabs-item-label">Write</span>', '<span class="fi-tabs-item-label">Preview</span>')
        ->toContain('class="trama-tabs trama-tabs-in-field"')
        ->toContain('wire:model="formData.notes"', 'rows="6"', 'placeholder="Leave a comment"')
        ->toContain("x-data=\"tramaMarkdownPreview('form0-notes', null, '')\"", 'x-on:trama-tab-opened.window=')
        // Required, and said to a screen reader: a browser cannot show its message on a text area hidden in a tab.
        ->toContain('aria-required="true"')
        ->not->toMatch('/<textarea[^>]*\srequired/');

    preg_match_all('/aria-selected="(true|false)"\s/', $html, $selected);

    expect($selected[1])->toBe(['true', 'false']);
});

it('previews the text with the rule of the piece of Markdown, asked of the server, and draws nothing again', function (): void {
    $form = theMarkdownForm(aFormWithMarkdown());
    $text = "# Notes\n\nA **bold** claim, <script>alert('stolen')</script> and [a link](javascript:alert(1)).";

    $answer = calledOnTheForm($form, [], 'markdownPreview', [$text])->assertOk();

    expect($answer->json('components.0.effects.returns.0'))->toBe(app(MarkdownHtml::class)->of($text))
        ->and($answer->json('components.0.effects.returns.0'))->toContain('<h1>Notes</h1>', '&lt;script&gt;', '<a>a link</a>')->not->toContain('<script')
        ->and($answer->json('components.0.effects.html'))->toBeNull();
});

it('previews as nothing what is not a text', function (): void {
    $answer = calledOnTheForm(theMarkdownForm(aFormWithMarkdown()), [], 'markdownPreview', [['not', 'a', 'text']])->assertOk();

    expect($answer->json('components.0.effects.returns.0'))->toBe('');
});

it('sends the text as it was written, not as HTML', function (): void {
    $seen = null;
    $form = theMarkdownForm(aFormWithMarkdown($seen));
    $text = "## Steps\n\n- [x] spun\n- [ ] woven <b>soon</b>";

    calledOnTheForm($form, ['formData.notes' => $text], 'submit', [0])->assertOk();

    expect($seen?->formData?->all())->toBe(['notes' => $text]);
});

it('opens on Write after an answer that marked the field, with its message, drawn anew', function (): void {
    $html = aFormWithMarkdown();
    preg_match('/wire:key="(form0-notes-markdown-[0-9a-f]+)"/', $html, $before);

    $answer = calledOnTheForm(theMarkdownForm($html), ['formData.notes' => '  '], 'submit', [0])->assertOk();
    $drawn = (string) $answer->json('components.0.effects.html');
    preg_match('/wire:key="(form0-notes-markdown-[0-9a-f]+)"/', $drawn, $after);
    preg_match_all('/aria-selected="(true|false)"\s/', $drawn, $selected);

    expect($drawn)->toContain('Fill in this field.', 'aria-invalid="true"', 'aria-describedby="form0-notes-error"')
        ->and($selected[1])->toBe(['true', 'false'])
        // Another key: Livewire draws the tabs anew, on Write, whichever tab the person was on.
        ->and($after[1])->not->toBe($before[1]);
});

it('is a text area for the form: a text, required checked by the form, and disabled in its skeleton', function (): void {
    $field = new FieldFactory()->markdown('notes')->disabled();
    $html = app(FieldRenderer::class)->render($field, 'Hello', [], 'formData.notes')->render();

    expect($html)->toContain('disabled')->not->toContain('aria-required');
});

it('comes drawn open on Preview with its preview drawn by the server, so nothing is asked when the page opens', function (): void {
    $html = app(FieldRenderer::class)->render(new FieldFactory()->markdown('body')->openOnPreview(), "## Steps\n\n<b>bold</b>", [], 'formData.body')->render();

    preg_match_all('/aria-selected="(true|false)"\s/', $html, $selected);

    expect($selected[1])->toBe(['false', 'true'])
        ->and($html)->toContain('<h2>Steps</h2>', '&lt;b&gt;bold&lt;/b&gt;')
        ->and($html)->not->toContain('x-intersect');
});

it('opens on Write with no preview drawn, which is asked when the tab Preview is opened', function (): void {
    $html = app(FieldRenderer::class)->render(new FieldFactory()->markdown('body'), '## Steps', [], 'formData.body')->render();

    expect($html)->not->toContain('<h2>Steps</h2>')
        ->toContain('x-on:trama-tab-opened.window=');
});
