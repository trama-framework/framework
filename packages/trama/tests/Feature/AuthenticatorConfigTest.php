<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use Trama\Data\Environment;
use Trama\Data\Session;
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Auth\AuthenticatorConfig;
use Trama\Screen\Auth\Authenticators;
use Trama\Screen\Auth\CallbackData;
use Trama\Screen\Auth\FormAuthenticator;
use Trama\Screen\Auth\RedirectAuthenticator;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Panel\Panel;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Auth\TokenAuthenticator;
use Trama\Tests\Fixtures\Data\GroupSource;

/*
 * The choices of an authenticator are written in config(), as every choice
 * of Trama: how long a call to the API of the login waits, when a token is
 * exchanged, which fields of a form have to be filled. A choice still
 * written as a method of its own is refused, never left to silence. And a
 * select with options from a source, which only a filter of a table reads, is
 * refused anywhere else.
 */

afterEach(function (): void {
    unset($_ENV['TRAMA_REFRESH_WHEN_SECONDS_LEFT']);
});

/** The authenticator of a panel, built as Trama builds it for a request. */
function authenticatorBuiltFor(string $class): ?Authenticator
{
    $panel = new class($class) extends Panel
    {
        public function __construct(private string $named) {}

        public function path(): string
        {
            return '/acme';
        }

        public function authenticator(): string
        {
            return $this->named;
        }
    };

    return app(Authenticators::class)->of($panel, aRecording());
}

it('has every choice of an authenticator at the default the old methods had', function (): void {
    $config = app(DemoAuthenticator::class)->resolvedConfig();

    expect([$config->request->resolvedTimeout(), $config->session->resolvedRefreshWhenSecondsLeft(), $config->form->resolvedRequiredFields()])
        ->toBe([10, 300, ['email', 'password']]);

    // The environment still says when a token is exchanged, unless config() says otherwise.
    $_ENV['TRAMA_REFRESH_WHEN_SECONDS_LEFT'] = '600';

    expect(app(DemoAuthenticator::class)->resolvedConfig()->session->resolvedRefreshWhenSecondsLeft())->toBe(600)
        // A login whose form asks for one token says so in config().
        ->and(app(TokenAuthenticator::class)->resolvedConfig()->form->resolvedRequiredFields())->toBe(['token']);
});

it('refuses an authenticator that still writes a choice as a method of its own, where it is built, naming it and where the choice is written now', function (): void {
    $timeout = new class(app(Environment::class), app(Factory::class), app(Translator::class)) extends FormAuthenticator
    {
        protected function path(): string
        {
            return '/auth';
        }

        protected function timeoutInSeconds(): int
        {
            return 30;
        }
    };

    $refresh = new class(app(Environment::class), app(Factory::class), app(Translator::class)) extends FormAuthenticator
    {
        protected function path(): string
        {
            return '/auth';
        }

        public function refreshWhenSecondsLeft(): int
        {
            return 60;
        }
    };

    $fields = new class(app(Environment::class), app(Factory::class), app(Translator::class)) extends FormAuthenticator
    {
        protected function path(): string
        {
            return '/auth';
        }

        /** @return list<string> */
        public function requiredFields(): array
        {
            return ['token'];
        }
    };

    app()->bind($timeout::class, fn () => $timeout);
    app()->bind($refresh::class, fn () => $refresh);
    app()->bind($fields::class, fn () => $fields);

    expect(fn () => authenticatorBuiltFor($timeout::class))->toThrow(LogicException::class, 'The authenticator ['.$timeout::class.'] has timeoutInSeconds(), which Trama no longer calls. Write the choice in config(AuthenticatorConfig $config): $config->request->timeout(...).')
        ->and(fn () => authenticatorBuiltFor($refresh::class))->toThrow(LogicException::class, 'has refreshWhenSecondsLeft(), which Trama no longer calls. Write the choice in config(AuthenticatorConfig $config): $config->session->refreshWhenSecondsLeft(...).')
        ->and(fn () => authenticatorBuiltFor($fields::class))->toThrow(LogicException::class, 'has requiredFields(), which Trama no longer calls. Write the choice in config(AuthenticatorConfig $config): $config->form->requiredFields(...).');
});

it('refuses a choice that makes no sense, and fields of a form on a login made somewhere else, naming the authenticator', function (Closure $choice, string $kind, string $says): void {
    $environment = app(Environment::class);
    $http = app(Factory::class);
    $translator = app(Translator::class);

    $authenticator = $kind === 'form'
        ? new class($environment, $http, $translator, $choice) extends FormAuthenticator
        {
            public function __construct(Environment $environment, Factory $http, Translator $translator, private Closure $choice)
            {
                parent::__construct($environment, $http, $translator);
            }

            protected function path(): string
            {
                return '/auth';
            }

            public function config(AuthenticatorConfig $config): AuthenticatorConfig
            {
                ($this->choice)($config);

                return $config;
            }
        }
    : new class($environment, $http, $translator, $choice) extends RedirectAuthenticator
    {
        public function __construct(Environment $environment, Factory $http, Translator $translator, private Closure $choice)
        {
            parent::__construct($environment, $http, $translator);
        }

        public function redirectTo(string $state, string $callbackUrl): string
        {
            return 'https://id.example.com/authorize';
        }

        public function loginFromCallback(CallbackData $callback): Session
        {
            throw new LogicException('Not asked here.');
        }

        public function config(AuthenticatorConfig $config): AuthenticatorConfig
        {
            ($this->choice)($config);

            return $config;
        }
    };

    expect(fn () => $authenticator->resolvedConfig())->toThrow(LogicException::class, 'The authenticator ['.$authenticator::class."] {$says}");
})->with([
    'a timeout of nothing' => [fn (AuthenticatorConfig $config) => $config->request->timeout(0), 'form', 'wrote a choice that makes no sense in config(): A call to the API of the login waits at least 1 second, and it was given 0.'],
    'an exchange after the end' => [fn (AuthenticatorConfig $config) => $config->session->refreshWhenSecondsLeft(-1), 'form', 'wrote a choice that makes no sense in config(): A token is exchanged with 0 seconds left or more, and it was given -1.'],
    'an empty field' => [fn (AuthenticatorConfig $config) => $config->form->requiredFields('token', ''), 'form', 'wrote a choice that makes no sense in config(): A field of the login has a name of at least one character, and it was given an empty one.'],
    'fields of a form with no form' => [fn (AuthenticatorConfig $config) => $config->form->requiredFields('token'), 'redirect', 'says which fields of a form are required, and its login is made somewhere else, with no form. Take $config->form->requiredFields() out of its config().'],
]);

it('refuses a select whose options come from a source wherever nobody reads them, naming the field and where it is', function (): void {
    $select = (new FieldFactory)->select('group')->optionsFrom(GroupSource::class, value: 'id', label: 'label');

    expect(fn () => app(FieldRenderer::class)->render($select, null, [], 'formData.group'))
        ->toThrow(LogicException::class, 'The select [group], at [formData.group], takes its options from ['.GroupSource::class.'], and only the filters of a table read the options of a source. In a form, write them with options([...]).');

    // Read, as a filter of a table reads it, it is drawn.
    $select->optionsRead(['1' => 'Retail'], null);

    expect(app(FieldRenderer::class)->render($select, '1', [], 'formData.group')->render())->toContain('Retail');
});
