<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use Trama\Data\Api\Apis;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Session;
use Trama\Data\Source;
use Trama\Data\Sources;
use Trama\Data\User;
use Trama\Instantiator;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Data\DemoApi;

/*
 * A source is built for one person. Who that is comes from whoever asks for
 * the source, never from the container.
 */

/** A source written by hand, which asks for a service and for who is signed in, in any order and under any name. */
final class HandWrittenSource extends Source
{
    public function __construct(
        public readonly Translator $aService,
        public readonly Session $whoever,
    ) {}

    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        return new ModelCollection([]);
    }

    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        throw new LogicException('Not used.');
    }
}

function someone(string $name): Session
{
    return new Session("token-of-{$name}", null, new User($name, $name, "{$name}@example.com"), []);
}

it('hands a source the session it was asked with, by the type its constructor names', function (): void {
    $source = app(Sources::class)->of(HandWrittenSource::class, someone('ana'), aRecording());

    expect($source)->toBeInstanceOf(HandWrittenSource::class)
        ->and($source->whoever->user->name)->toBe('ana')
        ->and($source->aService)->toBe(app(Translator::class));
});

it('builds each source for its own person, with nothing left from the one before', function (): void {
    $sources = app(Sources::class);

    $first = $sources->of(HandWrittenSource::class, someone('ana'), aRecording());
    $second = $sources->of(HandWrittenSource::class, someone('rui'), aRecording());

    expect($first->whoever->user->name)->toBe('ana')
        ->and($second->whoever->user->name)->toBe('rui');
});

it('builds a source over an API that talks as the person it was built for', function (): void {
    $source = app(Sources::class)->of(CustomerSource::class, DemoApi::signIn(DemoApi::READ_ONLY), aRecording());

    expect($source->list(new DataContext(null), new Criteria)->can('create'))->toBeFalse();
});

it('refuses to build as a source what is not one', function (): void {
    expect(fn () => app(Sources::class)->of(User::class, someone('ana'), aRecording()))
        ->toThrow(LogicException::class, 'is not a source');
});

it('hands over the Api tools it was given', function (): void {
    $apis = new Apis(app(Instantiator::class), app(Factory::class), app(Translator::class), someone('ana'), aRecording(), HandWrittenSource::class);

    expect(app(Instantiator::class)->makeFor(HandWrittenSource::class, $apis)->whoever)->toBe($apis->session);
});

it('says what to write to a source that takes a session for granted, where nobody is signed in', function (): void {
    expect(fn () => app(Instantiator::class)->makeKnowing(HandWrittenSource::class, null))
        ->toThrow(LogicException::class, '[HandWrittenSource] asks for a Session in its constructor, and nobody is signed in here. Write ?Session');
});
