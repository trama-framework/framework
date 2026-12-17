<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;
use Illuminate\Support\MessageBag;
use Livewire\Attributes\Locked;
use Livewire\Component;
use LogicException;
use Trama\Data\Api\ApiException;
use Trama\Data\DataContext;
use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Instantiator;
use Trama\Screen\Action\ActionButtons;
use Trama\Screen\Action\ActionContent;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Action\ActionRenderer;
use Trama\Screen\Action\Confirmation;
use Trama\Screen\Action\ConfirmationFactory;
use Trama\Screen\Block\Block;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Block\BlockState;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Block\FormBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Display\DisplayContent;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Form\FormContent;
use Trama\Screen\Form\FormRenderer;
use Trama\Screen\Form\PreviewsMarkdown;
use Trama\Screen\Form\SelectField;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInSlideOver;
use Trama\Screen\NextStep\PageAddresses;
use Trama\Screen\Notification\Notification;
use Trama\Screen\Page\BlockViewData;
use Trama\Screen\Page\ContainerViewData;
use Trama\Screen\Page\GridViewData;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Page\PieceRenderer;
use Trama\Screen\Page\SectionViewData;
use Trama\Screen\Page\TabsViewData;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Table\EmptyState;
use Trama\Texts;

/**
 * Shows one story of the gallery, and holds what its fields keep on the
 * server. Everything else is drawn by what draws it in a panel: a table is a
 * table component of its own, a display and a layout are drawn as a page
 * draws them.
 *
 * @internal
 */
final class GalleryStory extends Component
{
    use PreviewsMarkdown;

    /** The story to show, as it is named in the address. */
    #[Locked]
    public string $story = '';

    /**
     * The panel the gallery is opened in, which its tables are handed.
     *
     * @var class-string<Panel>|''
     */
    #[Locked]
    public string $panelClass = '';

    /** @var array<string, mixed> */
    public array $formData = [];

    /**
     * What is typed in each form of the story, by the place of its case.
     *
     * @var array<array-key, mixed>
     */
    public array $typed = [];

    private DisplayRenderer $displays;

    private GalleryIndex $index;

    private Instantiator $instantiator;

    private FieldRenderer $fields;

    private StoryCode $code;

    private BlockState $states;

    private PageLayout $layout;

    /** The code of a request a failed block shows in the gallery. */
    private const string CODE = '4bf92f3577b34da6a3ce929d0e0e4736';

    private CodeHighlighter $highlighter;

    private PieceRenderer $pieces;

    private GallerySources $sources;

    private Request $request;

    private FormContent $forms;

    private FormRenderer $formRenderer;

    public function boot(
        GalleryIndex $index,
        Instantiator $instantiator,
        FieldRenderer $fields,
        StoryCode $code,
        CodeHighlighter $highlighter,
        DisplayRenderer $displays,
        BlockState $states,
        PageLayout $layout,
        PieceRenderer $pieces,
        GallerySources $sources,
        Request $request,
        FormContent $forms,
        FormRenderer $formRenderer,
    ): void {
        $this->forms = $forms;
        $this->formRenderer = $formRenderer;
        $this->request = $request;
        $this->pieces = $pieces;
        $this->states = $states;
        $this->layout = $layout;
        $this->displays = $displays;
        $this->index = $index;
        $this->instantiator = $instantiator;
        $this->fields = $fields;
        $this->code = $code;
        $this->highlighter = $highlighter;
        $this->sources = $sources;
    }

    /**
     * @param  string  $panelClass  the panel the gallery is opened in, or the empty text for a story shown outside one
     */
    public function mount(string $story, string $panelClass = ''): void
    {
        $this->panelClass = is_subclass_of($panelClass, Panel::class) ? $panelClass : '';
        $this->story = $story;
        $this->formData = $this->resolveStory()->values();
    }

    public function render(): View
    {
        // Its update goes to the address of Livewire: a link to a page in a story is for the panel the gallery is in.
        $this->request->attributes->set(PanelRoutes::DRAWN_FOR, $this->panelClass);
        $story = $this->resolveStory();

        foreach ($story->errors() as $field => $message) {
            $this->addError("formData.{$field}", $message);
        }

        $cases = [];
        // A story of fields shows what they keep on the server; anything else is wide, and keeps nothing here.
        $wide = false;

        foreach ($story->cases() as $position => $case) {
            $wide = $wide || $case->kind !== StoryCaseKind::Field;

            $component = match ($case->kind) {
                StoryCaseKind::Field => $this->drawField(self::built($case->build, Field::class)),
                StoryCaseKind::Table => $this->blocks([new BlockViewData(GalleryTable::NAME, ['panelClass' => $this->panelClass, 'story' => $this->story, 'case' => $position], "case-{$position}")]),
                StoryCaseKind::Layout => $this->drawLayout(self::built($case->build, Block::class), $position),
                StoryCaseKind::EmptyBlock => $this->states->empty(self::built($case->build, EmptyState::class)),
                // The code of a request, as a block shows it: always the same here, so the picture of the story stays the same.
                StoryCaseKind::FailedBlock => $this->states->failed(self::built($case->build, ApiException::class), self::CODE),
                StoryCaseKind::Form => $this->drawForm(self::built($case->build, FormBlock::class), $case, $position),
                StoryCaseKind::Notification => $this->drawNotification($case->build),
                StoryCaseKind::ActionModal => $this->drawActionModal($case, $position),
                StoryCaseKind::ActionsBlock => $this->drawActionsBlock($case),
                StoryCaseKind::PageOver => $this->drawPageOver($case, $position),
                // A skeleton is drawn as a page draws it: the function of a display is called with no record.
                StoryCaseKind::Display => $case->skeleton
                    ? $this->displays->skeleton($this->content($case->build, null), self::loading())
                    : $this->displays->render($this->content($case->build, null)),
            };

            $cases[] = new StoryCaseViewData(
                name: $case->name,
                component: $component,
                code: $this->highlighter->highlight($this->code->of($case->rowActions ?? $case->onRowClick ?? $case->filters ?? $case->build)),
                waiting: $case->waiting,
            );
        }

        /** @var view-string $view */
        $view = 'trama::gallery.story';

        return view($view, [
            'data' => new StoryViewData(
                title: $story->title(),
                description: $story->description(),
                cases: $cases,
                wide: $wide,
                serverState: $wide ? null : $this->serverState(),
            ),
        ]);
    }

    /**
     * What a closure of a case built, of the type its kind says.
     *
     * @template T of object
     *
     * @param  class-string<T>  $type
     * @return T
     */
    private static function built(Closure $build, string $type): object
    {
        $built = $build();

        return $built instanceof $type ? $built : throw new LogicException('A case of the gallery built a ['.get_debug_type($built)."], and its kind draws a [{$type}].");
    }

    /**
     * What the function of a display of the story answered, checked as a page
     * checks it.
     *
     * @return list<Piece>
     */
    private function content(Closure $build, ?Model $record): array
    {
        return $this->instantiator->make(DisplayContent::class)->of($build($record), self::class);
    }

    /**
     * Blocks and organisers drawn with the view of the blocks of a page.
     *
     * @param  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>  $blocks
     */
    private function blocks(array $blocks): View
    {
        /** @var view-string $view */
        $view = 'trama::page.blocks';

        return view($view, ['blocks' => $blocks]);
    }

    /**
     * Organisers as a page draws them, with the same view: a table inside is
     * a table component of its own, and a display is drawn with its record.
     */
    private function drawLayout(Block $layout, int $position): View
    {
        // Refused here as on a page: widths that do not match, a section with nothing in it.
        $this->layout->leaves([$layout], self::class);
        $leaf = 0;

        return $this->blocks([$this->placed($layout, $position, $leaf)]);
    }

    /**
     * What a layout places, as a page places it.
     *
     * @param  int  $leaf  the place of the next table or display among those of the layout, counted as a page counts them
     */
    private function placed(mixed $block, int $position, int &$leaf): GridViewData|SectionViewData|ContainerViewData|TabsViewData|BlockViewData|Htmlable
    {
        $inside = function (array $items) use ($position, &$leaf): array {
            $placed = [];

            foreach ($items as $item) {
                $placed[] = $this->placed($item, $position, $leaf);
            }

            return $placed;
        };

        $at = $block instanceof TableBlock || $block instanceof DisplayBlock ? $leaf++ : null;

        return $this->layout->organiser($block, $inside) ?? match (true) {
            $block instanceof Piece, $block instanceof PieceBlock => $this->pieces->render($block),
            $block instanceof TableBlock => new BlockViewData(GalleryTable::NAME, ['panelClass' => $this->panelClass, 'story' => $this->story, 'case' => $position, 'leaf' => $at], "case-{$position}-{$at}"),
            // A display of a reference shows its record, read once for every display of it in the case.
            $block instanceof DisplayBlock => new HtmlString($this->displays->block($block, $block->reference === null ? null : $this->sources->record($block->reference, $this->request), self::class)->render()),
            default => throw new LogicException('A layout of the gallery holds tables, displays, grids, stacks and sections. A form is a case of its own.'),
        };
    }

    /**
     * The modal of an action, drawn by the renderer a panel draws it with,
     * from what the case asks: its confirmation and its fields.
     */
    private function drawActionModal(StoryCase $case, int $position): Htmlable
    {
        $asked = ($case->build)(new ConfirmationFactory, new FieldFactory);
        $confirmation = $asked['confirmation'];
        $fields = $asked['fields'];
        $label = is_string($case->rows[0]['label'] ?? null) ? $case->rows[0]['label'] : '';
        $values = is_array($case->rows[0]['values'] ?? null) ? $case->rows[0]['values'] : [];

        return $this->instantiator->make(ActionRenderer::class)->modal(
            heading: $confirmation->title ?? $label,
            message: $confirmation?->message,
            fields: $fields,
            values: $this->forms->checked($fields, $values),
            errors: $case->errors,
            confirm: $label,
            id: "story-action{$position}",
        );
    }

    /**
     * A block of actions, drawn as a page draws it, for a city of the
     * gallery that is open. In the gallery an action runs nothing.
     */
    private function drawActionsBlock(StoryCase $case): Htmlable
    {
        $place = 'a block of actions of the gallery';
        $record = new GalleryRow('lisbon', new Meta, ['id' => 'lisbon', 'name' => 'Lisbon', 'closed' => false]);
        $actions = $this->instantiator->make(ActionContent::class)->of(($case->build)(new ActionFactory), $place);

        return $this->instantiator->make(ActionButtons::class)->of($actions, new DataContext(null, $record), $record->id, is_subclass_of($this->panelClass, Panel::class) ? $this->panelClass : null, $place) ?? new HtmlString('');
    }

    /**
     * A page opened over another, drawn in its place, open: its title, its
     * head with the link to the page itself, and its blocks, drawn as the
     * gallery draws a layout.
     */
    private function drawPageOver(StoryCase $case, int $position): Htmlable
    {
        $step = ($case->build)(new NextStepFactory);

        $page = $this->instantiator->make($step->pageClass);
        $context = new DataContext(null, routeValues: array_filter($step->values, is_string(...), ARRAY_FILTER_USE_KEY));
        $leaf = 0;
        $blocks = array_map(fn (mixed $block): GridViewData|SectionViewData|ContainerViewData|TabsViewData|BlockViewData|Htmlable => $this->placed($block, $position, $leaf), $page->blocks(new BlockFactory, $context));

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::page.over';

        return new HtmlString(view($view, [
            'title' => $page->title($context),
            'slideOver' => $step instanceof OpenInSlideOver,
            // Drawn outside a panel, the page has no address to link to.
            'address' => is_subclass_of($this->panelClass, Panel::class) ? $this->instantiator->make(PageAddresses::class)->of($this->panelClass, $step, 'a page over another of the gallery') : '#',
            'blocks' => $blocks,
        ])->render());
    }

    /**
     * A form as a page draws it, with the same reader and the same
     * renderer: its fields empty, or with the values of its record, and the
     * messages the case wrote under them. Its skeleton is drawn as a block
     * draws it. What is typed is kept with the story, a form apart from the
     * others.
     */
    private function drawForm(FormBlock $form, StoryCase $case, int $position): View
    {
        $layout = $this->forms->layout($form, self::class);
        $fields = FormContent::flat($layout);
        $actions = $this->forms->actions($form, self::class);

        if ($case->skeleton) {
            return $this->formRenderer->render($layout, $actions, $this->forms->empty($fields), [], "case{$position}-", loading: self::loading());
        }

        $this->typed[$position] ??= $form->reference === null
            ? $this->forms->empty($fields)
            : $this->forms->of($fields, $this->sources->record($form->reference, $this->request), self::class);

        return $this->formRenderer->render($layout, $actions, $this->forms->checked($fields, is_array($this->typed[$position]) ? $this->typed[$position] : []), $case->errors, "case{$position}-", "typed.{$position}");
    }

    /**
     * A notification as the panel shows it: the event a form sends, sent
     * when the story opens and by a button. The notification itself is the
     * one of the shell, over the page.
     */
    private function drawNotification(Closure $build): View
    {
        $built = $build();

        $notification = match (true) {
            $built instanceof NextStep && $built->notification !== null => Notification::said($built->notification),
            $built instanceof ApiException => Notification::ofFailure($built, self::CODE),
            default => throw new LogicException('A case of the gallery that shows a notification builds a next step with notify(), or a failure of an API.'),
        };

        /** @var view-string $view */
        $view = 'trama::gallery.notification';

        return view($view, ['data' => new GalleryNotificationViewData($notification->text, [...$notification->payload(), 'stays' => true])]);
    }

    /**
     * A submit of a form of the gallery sends nothing: the story shows the
     * form, and the notifications are a story of their own.
     *
     * @internal Called by Livewire.
     */
    public function submit(mixed $index = 0): void {}

    /**
     * The buttons of the modal of an action, which in the gallery run
     * nothing.
     *
     * @internal Called by Livewire.
     */
    public function confirmAction(): void {}

    /**
     * The button that cancels the modal of an action, and Escape: in the
     * gallery the modal stays, to be looked at.
     *
     * @internal Called by Livewire.
     */
    public function closeAction(): void {}

    /** What a screen reader hears while a skeleton of the gallery loads, as a block says it. */
    public static function loading(): string
    {
        return Texts::of('trama::layout.block.loading');
    }

    private function resolveStory(): Story
    {
        $class = $this->index->find($this->story);

        if ($class === null) {
            throw new LogicException("The gallery has no story named [{$this->story}].");
        }

        return $this->instantiator->make($class);
    }

    /**
     * @param  Field<object>  $field
     */
    private function drawField(Field $field): View
    {
        // A select whose options come from a source reads them: the gallery has no API, and its sources answer by themselves.
        if ($field instanceof SelectField) {
            $this->sources->readOptions($field, $this->request);
        }

        $path = "formData.{$field->name}";
        $errorBag = $this->getErrorBag();

        return $this->fields->render(
            field: $field,
            value: $this->formData[$field->name] ?? null,
            errors: $errorBag instanceof MessageBag
                ? array_values(array_filter($errorBag->get($path), is_string(...)))
                : [],
            path: $path,
        );
    }

    private function serverState(): ?string
    {
        return $this->formData === [] ? null : json_encode($this->formData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
