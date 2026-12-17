<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Js;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Drawer\Utils;
use Livewire\Mechanisms\DataStore;
use LogicException;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\ApiSource;
use Trama\Data\DataContext;
use Trama\Data\FormData;
use Trama\Data\Model;
use Trama\Data\Session;
use Trama\Data\Source;
use Trama\Data\Sources;
use Trama\Instantiator;
use Trama\Record\BlockCall;
use Trama\Record\MiddlewareStep;
use Trama\Record\Recording;
use Trama\Record\Recordings;
use Trama\Record\SentElsewhere;
use Trama\Screen\Auth\CurrentSession;
use Trama\Screen\Auth\SessionGuard;
use Trama\Screen\Debug\DebugSwitch;
use Trama\Screen\Form\PreviewsMarkdown;
use Trama\Screen\Http\PerRequest;
use Trama\Screen\Page\Page;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelPages;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Plugin\LedHere;
use Trama\Screen\Plugin\PluginFooters;
use Trama\Texts;

/**
 * What every block is underneath: a component of its own, which knows its
 * panel and its page, and is guarded by what guards that page.
 *
 * The update of a block does not pass through the route of its page, and one
 * request can carry the updates of blocks of several pages and panels. So
 * nothing here is taken from the request or from the container: the panel,
 * the page and the route the block was drawn on are in the state of the
 * component, where the browser cannot change them. A block mounted while its page opens takes what the request of the
 * page already found. On every update, and when a block is loaded in a
 * request of its own, the middleware of that page is applied for this block
 * alone (PageGuard), and the session of the block is found there, before that
 * middleware runs: somebody signed in to the panel, or nobody. The session is
 * never in the state.
 *
 * When a middleware answers with a redirect, the block runs nothing and the
 * browser follows. When it refuses in any other way, this block alone stops
 * and says the person has no access to it: the other blocks of the same
 * request go on. When a
 * middleware sends the person elsewhere, the block runs nothing and draws
 * nothing, and the browser follows.
 *
 * What a block keeps between requests is what it asked for, never a model: a
 * model in the state goes whole to the browser, shown or not.
 *
 * What a block does is noted in a record. A block mounted while its page
 * opens writes in the record of that page. An update, and a block loaded in a
 * request of its own, has a record of its own: its middleware and its calls
 * to an API, and nothing of another block of the same request. The plugins of
 * the panel are asked what they show for it, and that travels in the answer
 * of the block, with no request of its own.
 *
 * A block that loads apart is not mounted while its page opens: Livewire
 * draws its skeleton (placeholder()), and mounts it in a request of its own
 * when it enters the visible area. What it is mounted with is kept, signed,
 * in the skeleton: the route of the page among it.
 *
 * When an API the block reads fails, the block alone fails: it draws, in its
 * place, the message the API wrote or a generic one with the code to quote to
 * support, and a button to try again. The other blocks go on. An API that
 * refuses the token is not this: the rules of a session apply. An error that
 * did not come from an API is a defect of the project, and goes up.
 *
 * @internal
 */
abstract class BlockComponent extends Component
{
    use PreviewsMarkdown;

    /** Marks, among what Livewire keeps about a component, a block that was sent elsewhere. */
    public const string STOPPED = 'trama.block-stopped';

    /** Marks, among what Livewire keeps about a component, the method that was asked of a block in this update. */
    public const string ASKED = 'trama.block-asked';

    /** @var class-string<Panel>|'' */
    #[Locked]
    public string $panelClass = '';

    /** @var class-string<Page>|'' */
    #[Locked]
    public string $pageClass = '';

    /**
     * The route the block was drawn on, as the router writes it
     * ("shop/customers"). The block is guarded by the middleware of that
     * route, the one its page is registered in.
     */
    #[Locked]
    public string $pageRoute = '';

    /**
     * The values of the address of the page, by their names in its route:
     * what $context->route() gives the page, in this block's own request too.
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $routeValues = [];

    /**
     * The key of the reference of record this block shares with others, or
     * the empty text for a block that loads alone. The blocks of one
     * reference wait, drawn as their skeletons, until the first of them is
     * seen; then each is asked to load, in the same tick, and Livewire sends
     * them in one request, where the record is read once (ReferenceRecords).
     */
    #[Locked]
    public string $reference = '';

    /** Whether the block is drawn as its skeleton, waiting for its reference to be seen. */
    #[Locked]
    public bool $waiting = false;

    /**
     * Where the page of the block is: the empty text on the page the address
     * opened, OVER on a page opened over it. The events of one never reach
     * the blocks of the other.
     */
    #[Locked]
    public string $layer = '';

    /**
     * On a page opened over another, the place of the block of the page
     * under it that opened it, which reloads with what this block does; -1
     * for none.
     */
    #[Locked]
    public int $opener = -1;

    /** The layer of the blocks of a page opened over another. */
    public const string OVER = 'over';

    /**
     * Its place among the blocks of its page that draw something, counted
     * depth first, the first being 0. The block is asked of its page by it,
     * in every request: what the page wrote of it, a function among it, is
     * never kept in the state.
     */
    #[Locked]
    public int $position = 0;

    /** The event every block of a page listens for: each asks its source again. Followed by a dot and a place, the block at that place alone. */
    public const string RELOAD_EVENT = 'trama-reload';

    /**
     * The blocks of the page that draw something, asked of the page once in this request.
     *
     * @var ?list<TableBlock|DisplayBlock|FormBlock|ActionsBlock>
     */
    private ?array $leaves = null;

    private ?Session $session = null;

    private bool $stopped = false;

    private bool $refused = false;

    private bool $isMounting = false;

    private Instantiator $instantiator;

    private PageGuard $guard;

    private SessionGuard $sessions;

    private Sources $sources;

    private Request $request;

    private DataStore $store;

    private Recordings $recordings;

    private PluginFooters $footers;

    private LedHere $ledHere;

    private DebugSwitch $debug;

    private PanelPages $pages;

    private Translator $translator;

    private ?Recording $recording = null;

    /** Whether the record is the one of this block alone, and not the one of the page that is opening. */
    private bool $hasItsOwnRecord = false;

    /** @var list<MiddlewareStep> what each middleware of the page answered for this block, when a plugin reads it */
    private array $steps = [];

    final public function boot(Instantiator $instantiator, PageGuard $guard, SessionGuard $sessions, Sources $sources, Request $request, DataStore $store, Recordings $recordings, PluginFooters $footers, LedHere $ledHere, DebugSwitch $debug, PanelPages $pages, Translator $translator): void
    {
        $this->pages = $pages;
        $this->translator = $translator;
        $this->recordings = $recordings;
        $this->footers = $footers;
        $this->ledHere = $ledHere;
        $this->debug = $debug;
        $this->instantiator = $instantiator;
        $this->guard = $guard;
        $this->sessions = $sessions;
        $this->sources = $sources;
        $this->request = $request;
        $this->store = $store;
    }

    /** On every update of the block: the middleware of its page is applied again, for this block alone. */
    final public function hydrate(): void
    {
        $this->passTheGuard();
    }

    /**
     * A block of a reference listens for it: when any block of the reference
     * is seen, or "Try again" is pressed on any, every block of it loads.
     *
     * @return array<string, string>
     */
    protected function getListeners(): array
    {
        return [
            ...($this->reference === '' ? [] : [self::referenceEvent($this->reference, $this->layer) => 'loadWithItsReference']),
            // After a submit or an action, the blocks it names reload, or every block of the page.
            self::reloadEvent($this->position, $this->layer) => 'reload',
            self::pageReloadEvent($this->layer) => 'reload',
        ];
    }

    /** The event that reloads the block at one place of its page, on the page the address opened or on the one over it. */
    final public static function reloadEvent(int $position, string $layer = ''): string
    {
        return self::pageReloadEvent($layer).'.'.$position;
    }

    /** The event that reloads every block of a page, the one the address opened or the one over it. */
    final public static function pageReloadEvent(string $layer = ''): string
    {
        return $layer === '' ? self::RELOAD_EVENT : self::RELOAD_EVENT.'-'.$layer;
    }

    /**
     * The block is asked again: it draws again, and so asks its source
     * again. A block that keeps something of what it read forgets it in
     * reloading().
     *
     * @internal Called by Livewire, for the event that reloads the block.
     */
    final public function reload(): void
    {
        $this->reloading();
    }

    /** What a block forgets when it is asked again. Nothing, for a block that keeps nothing of what it read. */
    protected function reloading(): void {}

    /**
     * The values of the address a block was mounted with, as text by name:
     * they were signed in its skeleton, and are checked all the same.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<string, string>
     */
    private static function valuesOfTheAddress(array $values): array
    {
        $checked = [];

        foreach ($values as $name => $value) {
            if (is_string($name) && is_scalar($value)) {
                $checked[$name] = (string) $value;
            }
        }

        return $checked;
    }

    /** The event a block of the reference sends when it is seen, or its "Try again" is pressed. */
    public static function referenceEvent(string $reference, string $layer = ''): string
    {
        return 'trama-reference.'.($layer === '' ? '' : $layer.'.').$reference;
    }

    /**
     * Loads the block with the other blocks of its reference, in the request
     * that carries them all. Asked again after a failure, it draws again.
     *
     * @internal Called by Livewire, for the event of the reference.
     */
    public function loadWithItsReference(): void
    {
        $this->waiting = false;
    }

    final public function render(): View|string
    {
        // The update of a block goes to the address of Livewire: what it draws, a link to a page among it, is for its panel.
        $this->request->attributes->set(PanelRoutes::DRAWN_FOR, $this->panelClass);

        // Waiting for its reference: its skeleton, which, when it is seen, asks every block of the reference to load.
        if ($this->waiting) {
            $skeleton = Utils::insertAttributesIntoHtmlRoot($this->skeleton(['position' => $this->position, 'routeValues' => $this->routeValues], $this->text('loading'))->render(), [
                'x-intersect.once' => 'Livewire.dispatch('.Js::from(self::referenceEvent($this->reference, $this->layer)).')',
            ]);

            return is_string($skeleton) ? $skeleton : '<div></div>';
        }

        $drawn = null;

        try {
            // A block its middleware refused, or sent elsewhere, draws nothing of its own.
            $drawn = $this->stopped ? null : $this->draw();
        } catch (BlockStopped) {
            // Stopped while it was working: its session ended, and the page was asked again.
        } catch (UnauthenticatedException $refused) {
            // Refused with nobody signed in: not a failure of this block, see afterTheApiRefused().
            throw $refused;
        } catch (ApiException $failed) {
            // The API failed: this block alone says so, in its place. Anything else goes up.
            $drawn = $this->failure($failed);
        }

        // Mounted while its page opens: what it did from enter() to here is its part of the record of the page.
        if (! $this->hasItsOwnRecord) {
            $this->recording?->blockEnded();
        }

        $this->showTheFooters();

        if ($drawn !== null) {
            return $drawn;
        }

        return $this->refused ? $this->refusal() : '<div></div>';
    }

    /**
     * Asks the plugins of the panel what they show for this update, and sends
     * it with the answer of the block: the script of Trama puts it at the
     * foot of the page. A block mounted while its page opens sends nothing:
     * what it did is in the record of the page, shown with the page.
     */
    private function showTheFooters(): void
    {
        if (! $this->hasItsOwnRecord || $this->recording === null) {
            return;
        }

        $panel = $this->panel();

        if ($panel->plugins() === []) {
            return;
        }

        $asked = $this->store->get($this, self::ASKED);

        if ($asked instanceof BlockCall) {
            $this->recording->wasAsked($asked);
        }

        foreach ($this->footers->ofBlock($panel, $this->recording->record($this->steps)) as $position => $html) {
            $this->dispatch(PluginFooters::EVENT, plugin: $position, html: $html);
        }
    }

    /** The name of the block in its record. A block that shows something a project named says that name. */
    protected function recordedAs(): string
    {
        $name = $this->getName();

        return is_string($name) ? $name : static::class;
    }

    /** The API failed: the block says so in its own place, with a button that asks again for this block alone. */
    private function failure(ApiException $failed): View
    {
        return $this->make(BlockState::class)->failed($failed, $this->recording()->traceId, $this->reference === '' ? null : self::referenceEvent($this->reference, $this->layer));
    }

    /**
     * The record of a reference, read once in this request for every block
     * of it that loads here: a failure is kept too, and each block says so.
     */
    final protected function recordOf(RecordReference $reference): Model
    {
        /** @var Model */
        return PerRequest::once($this->request, $reference->readOnce(), fn (): Model => $this->ask(fn (?Session $session): Model => $reference->recordIn($this->source($reference->sourceClass, $session), $this->context())));
    }

    /**
     * What a block that loads apart shows until it is loaded: its skeleton,
     * in the shape it will have. Livewire asks for it while the page opens,
     * before the block is mounted, with what the block will be mounted with.
     * Nothing is read from an API for it.
     *
     * @param  array<array-key, mixed>  $params
     */
    final public function placeholder(array $params): View
    {
        // Not mounted, so not booted either: the services come from the container, once.
        app()->call([$this, 'boot']);

        if (method_exists($this, 'booted')) {
            app()->call([$this, 'booted']);
        }

        $panelClass = $params['panelClass'] ?? null;
        $pageClass = $params['pageClass'] ?? null;

        if (! is_string($panelClass) || ! is_subclass_of($panelClass, Panel::class) || ! is_string($pageClass) || ! is_subclass_of($pageClass, Page::class)) {
            throw new LogicException('A block was started without the panel and the page it belongs to.');
        }

        $this->panelClass = $panelClass;
        $this->pageClass = $pageClass;
        $position = $params['position'] ?? null;
        $this->position = is_int($position) ? $position : 0;
        $this->routeValues = self::valuesOfTheAddress(is_array($params['routeValues'] ?? null) ? $params['routeValues'] : []);
        $this->layer = ($params['layer'] ?? '') === self::OVER ? self::OVER : '';
        $this->opener = is_int($params['opener'] ?? null) ? $params['opener'] : -1;

        $this->request->attributes->set(PanelRoutes::DRAWN_FOR, $panelClass);

        // The page is opening, and has passed its middleware: whoever it found is who the skeleton is drawn for.
        $this->session = $this->request->attributes->has(CurrentSession::FOUND) ? CurrentSession::from($this->request) : null;

        return $this->skeleton($params, $this->text('loading'));
    }

    /**
     * The skeleton of the block, drawn by placeholder(), and while it waits
     * for its reference. Its place and the values of the address are set
     * already: the block of the page is asked by them.
     *
     * @param  array<array-key, mixed>  $params  what the block will be mounted with, or was
     */
    abstract protected function skeleton(array $params, string $loading): View;

    /**
     * The block of the page this component draws, at its place: asked of the
     * page, with the values of the address, once in this request.
     */
    final protected function blockOfThePage(): TableBlock|DisplayBlock|FormBlock|ActionsBlock
    {
        return $this->blocksOfThePage()[$this->position]
            ?? throw new LogicException("The page [{$this->pageClass}] has no block at the place [{$this->position}] of its blocks any more.");
    }

    /**
     * Every block of the page that draws something, each at its place:
     * asked of the page, with the values of the address, once in this
     * request.
     *
     * @return list<TableBlock|DisplayBlock|FormBlock|ActionsBlock>
     */
    final protected function blocksOfThePage(): array
    {
        if ($this->leaves !== null) {
            return $this->leaves;
        }

        if (! is_subclass_of($this->pageClass, Page::class)) {
            throw new LogicException('A block was started without the page it belongs to.');
        }

        $page = $this->make($this->pageClass);

        return $this->leaves = $this->make(PageLayout::class)->leaves($page->blocks(new BlockFactory, $this->context()), $this->pageClass);
    }

    private function text(string $key): string
    {
        return (new Texts($this->translator))->get("trama::layout.block.{$key}");
    }

    /** A middleware of the page refused this block: it says so, in its own place. */
    private function refusal(): View
    {
        return $this->make(BlockState::class)->refused();
    }

    /** What the block shows. */
    abstract protected function draw(): View;

    /**
     * Called by mount() of each block, with the panel and the page that place
     * it and what every block is mounted with, after what is its own.
     *
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  int  $position  its place among the blocks of its page that draw something
     * @param  string  $pageRoute  for a block that loads apart, the route its page was drawn on, kept signed in its skeleton; empty otherwise
     * @param  array<array-key, mixed>  $routeValues  the values of the address of the page, by their names
     * @param  string  $reference  the key of the reference it shares with other blocks, or the empty text
     * @param  bool  $waiting  whether it waits, as its skeleton, for its reference to be seen
     * @param  string  $layer  OVER for a block of a page opened over another, the empty text otherwise
     * @param  int  $opener  on a page opened over another, the place of the block under it that opened it; -1 for none
     */
    final protected function enter(string $panelClass, string $pageClass, int $position = 0, string $pageRoute = '', array $routeValues = [], string $reference = '', bool $waiting = false, string $layer = '', int $opener = -1): void
    {
        $this->position = $position;
        $this->layer = $layer === self::OVER ? self::OVER : '';
        $this->opener = $opener;
        $this->routeValues = self::valuesOfTheAddress($routeValues);
        $this->reference = $reference;
        $this->waiting = $waiting;
        $this->panelClass = $panelClass;
        $this->pageClass = $pageClass;
        $this->pageRoute = $this->routeItIsDrawnOn($pageRoute);
        $this->isMounting = true;

        $this->passTheGuard();

        $this->isMounting = false;

        if (! $this->hasItsOwnRecord) {
            $this->recording?->blockStarted($this->recordedAs());
        }
    }

    /**
     * The route the block is being placed on: the one the router matched,
     * when it is a route of the page of the block, which is so while that
     * page opens. A block that loads apart takes the route its page was drawn
     * on, which its skeleton kept signed, when the panel still has it for
     * that page. A block placed anywhere else takes the first route the panel
     * registered for its page. Nothing of it comes from the browser.
     */
    private function routeItIsDrawnOn(string $drawnOn): string
    {
        $matched = $this->request->route();

        if ($matched instanceof Route && $this->isOfThePage($matched)) {
            return $matched->uri();
        }

        if ($drawnOn !== '' && is_subclass_of($this->panelClass, Panel::class) && is_subclass_of($this->pageClass, Page::class) && $this->pages->routeAt($this->panelClass, $this->pageClass, $drawnOn) !== null) {
            return $drawnOn;
        }

        return is_subclass_of($this->panelClass, Panel::class) && is_subclass_of($this->pageClass, Page::class)
            ? ($this->pages->route($this->panelClass, $this->pageClass)?->uri() ?? '')
            : '';
    }

    private function isOfThePage(Route $route): bool
    {
        return ($route->defaults[PanelRoutes::PAGE] ?? null) === $this->pageClass && ($route->defaults[PanelRoutes::PANEL] ?? null) === $this->panelClass;
    }

    /**
     * Runs something that asks a source, for whoever is signed in, or for
     * nobody on a page that asks for no session. When the API refuses the
     * token, the rules of a session apply: the block goes on with the token
     * another request exchanged meanwhile, or the session is over, and then
     * the page decides: see afterTheApiRefused().
     *
     * @template T
     *
     * @param  Closure(?Session): T  $ask
     * @return T
     */
    final protected function ask(Closure $ask): mixed
    {
        if ($this->stopped) {
            throw new BlockStopped;
        }

        try {
            return $ask($this->session);
        } catch (UnauthenticatedException $refused) {
            $this->afterTheApiRefused($refused);
        }

        try {
            return $ask($this->session);
        } catch (UnauthenticatedException $refused) {
            $this->afterTheApiRefused($refused);

            throw $refused;
        }
    }

    /**
     * Runs something that writes, once, for whoever is signed in. It is
     * never run again: when the API refuses the token, the rules of a
     * session apply, the session becoming the one another request exchanged
     * or ending, and the refusal goes up for the block to say so.
     *
     * @template T
     *
     * @param  Closure(): T  $write
     * @return T
     */
    final protected function askOnce(Closure $write): mixed
    {
        if ($this->stopped) {
            throw new BlockStopped;
        }

        try {
            return $write();
        } catch (UnauthenticatedException $refused) {
            $this->afterTheApiRefused($refused);

            throw $refused;
        }
    }

    /**
     * The API refused the token this block used. The session becomes the one
     * another request exchanged meanwhile, or it is over and forgotten. Then
     * the middleware of the page is asked again, for whoever is there now: a
     * page that requires a session sends the person to the login, an open one
     * lets the block go on with nobody signed in.
     */
    private function afterTheApiRefused(UnauthenticatedException $refused): void
    {
        // Nobody was signed in: there is no session to end, and the fault is somewhere else.
        if ($this->session === null) {
            throw $refused;
        }

        $this->sessions->afterTheApiRefused($this->request, $this->panel(), $this->session, $this->recording());

        $this->passTheGuard();

        if ($this->stopped) {
            throw new BlockStopped;
        }
    }

    /**
     * A source, for the session the block was handed in ask(). A source over
     * an API needs somebody signed in.
     *
     * @param  class-string  $class
     * @return Source<Model>
     */
    final protected function source(string $class, ?Session $session): Source
    {
        if ($session !== null) {
            return $this->sources->of($class, $session, $this->recording());
        }

        if (is_subclass_of($class, ApiSource::class)) {
            throw new LogicException("The page [{$this->pageClass}] shows records of [{$class}], which reads an API, and nobody is signed in there. Add RequireSession to the middleware of the route of the page, of its resource or of its panel.");
        }

        if (! is_subclass_of($class, Source::class)) {
            throw new LogicException("[{$class}] is not a source. A source extends ApiSource, or Source when its records do not come from an API.");
        }

        // A source written by hand may still ask who is signed in, and here it is nobody.
        return $this->instantiator->makeKnowing($class, null);
    }

    /**
     * The situation of a method of the page that acts, such as the method of
     * a submit: the context of the block, with the record and the values it
     * acts on, and the one context that hands a source, built for whoever is
     * signed in to the panel.
     *
     * @param  ?Model  $parentModel  the record the record acted on is of, for a row of a table of a record
     * @return DataContext<Model>
     */
    final protected function contextThatActs(?Model $model, ?FormData $formData, ?Model $parentModel = null): DataContext
    {
        return new DataContext($this->session, $model, $parentModel, $this->routeValues, $formData, function (string $class): Source {
            if ($this->session === null && is_subclass_of($class, ApiSource::class)) {
                throw new LogicException("The page [{$this->pageClass}] asks \$context->source() for [{$class}], which talks to an API, and nobody is signed in there. Add RequireSession to the middleware of the route of the page, of its resource or of its panel.");
            }

            return $this->source($class, $this->session);
        });
    }

    /** The code of the request this block works in: what a person quotes to support. */
    final protected function traceId(): string
    {
        return $this->recording()->traceId;
    }

    /**
     * The class of the panel the block is of.
     *
     * @return class-string<Panel>
     */
    final protected function panelOfTheBlock(): string
    {
        if (! is_subclass_of($this->panelClass, Panel::class)) {
            throw new LogicException('A block was started without the panel it belongs to.');
        }

        return $this->panelClass;
    }

    /**
     * The situation the block is in, for a method of a project that asks for
     * it, and for a source it asks: who is signed in to the panel, or nobody,
     * and the values of the address of its page. It is the context its page
     * was built with, written here once for everything the block calls.
     *
     * @param  ?Model  $parentModel  the record the rows of a table are of, for the source of those rows
     * @return DataContext<Model>
     */
    final protected function context(?Model $parentModel = null): DataContext
    {
        return new DataContext($this->session, parentModel: $parentModel, routeValues: $this->routeValues);
    }

    /**
     * The situation of one record of the block, a row or the record of a
     * block of actions, for a method of a project that reads it, as
     * visible() of an action. It hands no source.
     *
     * @return DataContext<Model>
     */
    final protected function contextOf(Model $model, ?Model $parentModel = null): DataContext
    {
        return new DataContext($this->session, $model, $parentModel, $this->routeValues);
    }

    /**
     * The query of the address of the page, while that page opens: what a
     * block that keeps something in the address starts from. It is whatever
     * a stranger typed, and the block checks each value before using it. A
     * block placed anywhere else, or loaded in a request of its own, starts
     * from nothing.
     *
     * @return array<array-key, mixed>
     */
    final protected function queryOfThePage(): array
    {
        $matched = $this->request->route();

        return $matched instanceof Route && $this->isOfThePage($matched) ? $this->request->query->all() : [];
    }

    /** The request this block works in: what is read for it during the request is kept there, and with nothing else. */
    final protected function request(): Request
    {
        return $this->request;
    }

    /**
     * An object of a class a project named, such as a table.
     *
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return T
     */
    final protected function make(string $class): object
    {
        return $this->instantiator->make($class);
    }

    private function passTheGuard(): void
    {
        if (! is_subclass_of($this->panelClass, Panel::class) || ! is_subclass_of($this->pageClass, Page::class)) {
            throw new LogicException('A block was started without the panel and the page it belongs to.');
        }

        // Mounted while its own page opens: the page has just passed its middleware
        // in this very request, and nothing runs again. The route is the one the
        // router matched, not something the browser says.
        $matched = $this->request->route();

        if ($this->isMounting && $matched instanceof Route && $this->isOfThePage($matched) && $matched->uri() === $this->pageRoute && $this->request->attributes->has(CurrentSession::FOUND)) {
            $this->session = CurrentSession::from($this->request);
            $this->recording = Recording::of($this->request);

            return;
        }

        // Updated, or loaded in a request of its own: the middleware of the page is applied for this block.
        // What each one answered is worked out only when a plugin of the panel is there to read it.
        $this->hasItsOwnRecord = $this->hasItsOwnRecord || $this->recording === null;

        $passage = $this->guard->pass($this->request, $this->panelClass, $this->pageClass, $this->pageRoute, $this->recording(), $this->panel()->plugins() !== [], $this->routeValues);

        $this->session = $passage->session;
        $this->steps = $passage->middleware;

        if ($passage->redirect !== null) {
            $this->stop($passage->redirect);
        }

        if ($passage->refused) {
            $this->refuse();
        }
    }

    /** The block alone stops: it runs nothing, and draws that the person has no access to it. */
    private function refuse(): void
    {
        $this->stopped = true;
        $this->refused = true;
        $this->store->set($this, self::STOPPED, true);
    }

    /** From here on the block calls nothing and draws nothing: see the listener in the service provider. */
    private function stop(string $redirect): void
    {
        $this->stopped = true;
        $this->store->set($this, self::STOPPED, true);

        if (! $this->hasItsOwnRecord) {
            // Mounted while its page opens: the record is the one of the page, and the page keeps it, once, when it
            // answers with this redirect. It is told what the middleware answered now, which is what sent the person away.
            $this->recording()->theMiddlewareAnsweredAgain($this->steps);
        } elseif ($this->debug->watches($panel = $this->panel())) {
            // The browser leaves, and this update is never drawn. Its record waits for the page the person ends up on.
            $this->ledHere->keep($this->request, $panel, $this->recording()->record($this->steps, new SentElsewhere(Recording::pathOf($redirect))));
        }

        $this->redirect($redirect);
    }

    /** The record this block writes in: the one of the page that is opening, or its own. */
    private function recording(): Recording
    {
        return $this->recording ??= $this->recordings->start($this->request, $this->panelClass, $this->pageClass, $this->recordedAs());
    }

    private function panel(): Panel
    {
        if (! is_subclass_of($this->panelClass, Panel::class)) {
            throw new LogicException('A block was started without the panel it belongs to.');
        }

        return $this->instantiator->make($this->panelClass);
    }
}
