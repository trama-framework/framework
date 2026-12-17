<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Encryption\Encrypter;
use JsonException;
use Trama\Screen\NextStep\OpenInModal;
use Trama\Screen\NextStep\OpenInSlideOver;
use Trama\Screen\NextStep\PageAddresses;
use Trama\Screen\Panel\Panel;

/**
 * A page to open over another, as the browser carries it: its panel, its
 * class, the values of its address, how it is shown and the block that
 * opened it, signed with the key of the application. The browser asks for
 * it back by this text, and what it did not get from the server is refused:
 * it cannot name another page, nor another value.
 *
 * @internal
 */
final readonly class PageOver
{
    public function __construct(private Encrypter $encrypter) {}

    /**
     * The step written as the text the browser carries. The values of the
     * address are checked against the route of the page, as for a page that
     * opens: what differs is refused with the names of the route.
     *
     * @param  class-string<Panel>  $panelClass
     * @param  int  $opener  the place of the block of the page under it that opened it, or -1 for none
     * @param  string  $writtenIn  where the step was written, as a refusal says it
     */
    public function sign(string $panelClass, OpenInModal|OpenInSlideOver $step, int $opener, string $writtenIn, PageAddresses $addresses): string
    {
        $address = $addresses->of($panelClass, $step, $writtenIn);
        $payload = base64_encode(json_encode([
            'panel' => $panelClass,
            'page' => $step->pageClass,
            'values' => $step->values,
            'slideOver' => $step instanceof OpenInSlideOver,
            'opener' => $opener,
            'address' => $address,
        ], JSON_THROW_ON_ERROR));

        return $payload.'.'.$this->signature($payload);
    }

    /**
     * What a signed text says, or null when it is not one the server wrote,
     * or not for this panel.
     *
     * @param  class-string<Panel>  $panelClass
     * @return ?array{page: class-string<Page>, values: array<string, string>, slideOver: bool, opener: int, address: string}
     */
    public function open(mixed $signed, string $panelClass): ?array
    {
        if (! is_string($signed) || substr_count($signed, '.') !== 1) {
            return null;
        }

        [$payload, $signature] = explode('.', $signed);

        if (! hash_equals($this->signature($payload), $signature)) {
            return null;
        }

        try {
            $read = json_decode((string) base64_decode($payload, true), true, 4, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (! is_array($read) || ($read['panel'] ?? null) !== $panelClass || ! is_string($read['page'] ?? null) || ! is_subclass_of($read['page'], Page::class) || ! is_array($read['values'] ?? null) || ! is_int($read['opener'] ?? null) || ! is_string($read['address'] ?? null)) {
            return null;
        }

        $values = [];

        foreach ($read['values'] as $name => $value) {
            if (! is_string($name) || ! is_string($value)) {
                return null;
            }

            $values[$name] = $value;
        }

        return ['page' => $read['page'], 'values' => $values, 'slideOver' => ($read['slideOver'] ?? false) === true, 'opener' => $read['opener'], 'address' => $read['address']];
    }

    private function signature(string $payload): string
    {
        return hash_hmac('sha256', 'trama-page-over|'.$payload, $this->encrypter->getKey());
    }
}
