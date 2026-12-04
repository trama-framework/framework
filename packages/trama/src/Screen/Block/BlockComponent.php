<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Mechanisms\DataStore;
use LogicException;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\ApiSource;
use Trama\Data\Model;
use Trama\Data\Session;
use Trama\Data\Source;
use Trama\Data\Sources;
use Trama\Instantiator;
use Trama\Screen\Auth\CurrentSession;
use Trama\Screen\Auth\SessionGuard;
use Trama\Screen\Page\Page;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;

/**
 * What every block is underneath: a component of its own, which knows its
 * panel and its page, and is guarded by what guards that page.
 *
 * The update of a block does not pass through the route of its page, and one
 * request can carry the updates of blocks of several pages and panels. So
 * nothing here is taken from the request or from the container: the panel and
 * the page are in the state of the component, where the browser cannot change
 * them. A block mounted while its page opens takes what the request of the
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
 * @internal
 */
abstract class BlockComponent extends Component
{
    /** Marks, among what Livewire keeps about a component, a block that was sent elsewhere. */
    public const string STOPPED = 'trama.block-stopped';

    /** @var class-string<Panel>|'' */
    #[Locked]
    public string $panelClass = '';

    /** @var class-string<Page>|'' */
    #[Locked]
    public string $pageClass = '';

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

    final public function boot(Instantiator $instantiator, PageGuard $guard, SessionGuard $sessions, Sources $sources, Request $request, DataStore $store): void
    {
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

    final public function render(): View|string
    {
        $drawn = null;

        try {
            // A block its middleware refused, or sent elsewhere, draws nothing of its own.
            $drawn = $this->stopped ? null : $this->draw();
        } catch (BlockStopped) {
            // Stopped while it was working: its session ended, and the page was asked again.
        }

        if ($drawn !== null) {
            return $drawn;
        }

        return $this->refused ? $this->refusal() : '<div></div>';
    }

    /** A middleware of the page refused this block: it says so, in its own place. */
    private function refusal(): View
    {
        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::block.refused';

        return view($view);
    }

    /** What the block shows. */
    abstract protected function draw(): View;

    /**
     * Called by mount() of each block, with the panel and the page that place it.
     *
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     */
    final protected function enter(string $panelClass, string $pageClass): void
    {
        $this->panelClass = $panelClass;
        $this->pageClass = $pageClass;
        $this->isMounting = true;

        $this->passTheGuard();

        $this->isMounting = false;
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

        $this->sessions->afterTheApiRefused($this->request, $this->panel(), $this->session);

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
            return $this->sources->of($class, $session);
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
        if ($this->isMounting && $this->request->route(PanelRoutes::PAGE) === $this->pageClass && $this->request->route('panelClass') === $this->panelClass && $this->request->attributes->has(CurrentSession::FOUND)) {
            $this->session = CurrentSession::from($this->request);

            return;
        }

        // Updated, or loaded in a request of its own: the middleware of the page is applied for this block.
        $passage = $this->guard->pass($this->request, $this->panelClass, $this->pageClass);

        $this->session = $passage->session;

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

        $this->redirect($redirect);
    }

    private function panel(): Panel
    {
        if (! is_subclass_of($this->panelClass, Panel::class)) {
            throw new LogicException('A block was started without the panel it belongs to.');
        }

        return $this->instantiator->make($this->panelClass);
    }
}
