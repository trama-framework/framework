<?php

declare(strict_types=1);

namespace Trama;

use Illuminate\Contracts\Translation\Translator;

/**
 * A text of Trama in the language of the application, with its words in
 * place (":count"). A key with no text is shown as itself, so a missing
 * translation is seen, never hidden.
 *
 * @internal
 */
final readonly class Texts
{
    public function __construct(private Translator $translator) {}

    /**
     * @param  string  $key  the whole key: "trama::table.pagination.next"
     * @param  array<string, string>  $replace
     */
    public function get(string $key, array $replace = []): string
    {
        $text = $this->translator->get($key, $replace);

        return is_string($text) ? $text : $key;
    }

    /**
     * The same, for a piece that is built with no services: the translator
     * of the application is the one in the container.
     *
     * @param  array<string, string>  $replace
     */
    public static function of(string $key, array $replace = []): string
    {
        return app(self::class)->get($key, $replace);
    }
}
