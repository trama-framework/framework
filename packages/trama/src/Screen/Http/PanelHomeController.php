<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Composer\InstalledVersions;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Trama\Instantiator;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;
use Trama\Screen\Panel\PanelShell;
use Trama\Screen\Panel\WelcomeData;

/**
 * The address of the panel itself. Until pages exist, it welcomes whoever
 * just installed Trama (in debug mode) or says the panel is empty (otherwise).
 *
 * @internal
 */
final readonly class PanelHomeController
{
    private const string PACKAGE = 'trama/trama';

    private const string REPOSITORY = 'https://github.com/trama-framework/framework';

    private const string DOCUMENTATION = 'https://trama-framework.github.io/docs/';

    public function __construct(
        private Instantiator $instantiator,
        private Factory $view,
        private UrlGenerator $url,
        private Repository $config,
        private Application $application,
        private PanelShell $shell,
    ) {}

    public function __invoke(Request $request): View
    {
        $panelClass = $request->route('panelClass');

        if (! is_string($panelClass) || ! is_a($panelClass, Panel::class, true)) {
            throw new NotFoundHttpException;
        }

        $panel = $this->instantiator->make($panelClass);
        $shell = $this->shell->data($panel, $panel->name());

        // The names of the classes of a project are not for a visitor to read.
        if ($this->config->get('app.debug') !== true) {
            /** @var view-string $empty The analyser does not see the views of a package. */
            $empty = 'trama::panel.empty';

            return $this->view->make($empty, ['data' => $shell]);
        }

        /** @var view-string $welcome */
        $welcome = 'trama::panel.welcome';

        return $this->view->make($welcome, [
            'data' => new WelcomeData(
                shell: $shell,
                panelClass: $panelClass,
                panelPath: $panel->path(),
                themeClass: $panel->theme(),
                version: $this->version(),
                documentationUrl: self::DOCUMENTATION.($this->application->getLocale() === 'pt_BR' ? 'pt-br/' : ''),
                galleryUrl: $this->url->route('trama.'.PanelRoutes::key($panel).'.gallery'),
                repositoryUrl: self::REPOSITORY,
            ),
        ]);
    }

    private function version(): string
    {
        return InstalledVersions::isInstalled(self::PACKAGE)
            ? (InstalledVersions::getPrettyVersion(self::PACKAGE) ?? 'unknown')
            : 'unknown';
    }
}
