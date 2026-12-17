<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Illuminate\Http\Request;
use LogicException;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\NextStep\PageAddresses;
use Trama\Screen\Page\Page;
use Trama\Screen\Panel\PanelRoutes;

/**
 * Where a text leads: an address written whole, or a page of the panel with
 * the values of its address by name. An address that runs code, such as
 * javascript:, is refused when it is written. A page is found in the routes
 * of the panel when the text is drawn, and its names are checked as
 * openInPage() checks them. An address of another site opens in a new tab,
 * with nothing of the panel handed to it.
 *
 * @internal A project writes it with link() of a text.
 */
final readonly class TextLink
{
    /** The schemes an address written whole may have: a site, an email, a telephone. */
    private const array SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /**
     * @param  array<array-key, string>  $values  for a page, the values of its address, as they were written: each by its name
     * @param  ?class-string<Page>  $pageClass  the page it leads to, or null for an address written whole
     * @param  string  $named  what has the link, as a refusal names it: "the text [#158]", "the column [title]"
     */
    private function __construct(
        public string $address,
        public array $values,
        public ?string $pageClass,
        public string $named,
    ) {}

    /**
     * The link a text or a column wrote, checked: an address of a site,
     * written whole or from the root of the site, or a page of the panel.
     * Null for a null address, which leads nowhere.
     *
     * @param  array<array-key, string>  $values
     * @param  string  $named  what has the link, as a refusal names it: "the text [#158]", "the column [title]"
     */
    public static function of(?string $address, array $values, string $named): ?self
    {
        if ($address === null) {
            if ($values !== []) {
                throw new LogicException("The link of {$named} gives values to no address. Values are of a page of the panel: ->link(OrderPage::class, id: \$id).");
            }

            return null;
        }

        if (is_subclass_of($address, Page::class)) {
            return new self($address, $values, $address, $named);
        }

        if ($values !== []) {
            throw new LogicException("The link of {$named} gives values to [{$address}], which is not a page of Trama. Values are of a page of the panel: ->link(OrderPage::class, id: \$id). An address written whole takes none: ->link('https://acme.test/orders/12').");
        }

        if (trim($address) === '') {
            throw new LogicException("The link of {$named} leads to an empty address. A link leads to an address written whole, such as 'https://acme.test/orders/12', or to a page of the panel: ->link(OrderPage::class, id: \$id).");
        }

        $scheme = self::schemeOf($address);

        if ($scheme !== null && ! in_array($scheme, self::SCHEMES, true)) {
            throw new LogicException("The link of {$named} leads to [{$address}], an address of the scheme [{$scheme}], which a link of the panel does not open: it could run code on the screen of whoever is signed in. A link leads to an address of a site, written whole with http or https, such as 'https://acme.test/orders/12', or from the root of the site, such as '/orders'; to mailto: or tel:; or to a page of the panel: ->link(OrderPage::class, id: \$id).");
        }

        return new self($address, [], null, $named);
    }

    /** A text, as a refusal of its link names it. */
    public static function ofText(?string $text): string
    {
        return $text === null || $text === '' ? 'a text that is missing' : "the text [{$text}]";
    }

    /**
     * The text inside its link: an address of another site opens in a new
     * tab, and a page of the panel is found in its routes now.
     *
     * @param  string  $inner  what the link holds, escaped already
     */
    public function html(string $inner): string
    {
        $request = app(Request::class);
        $href = $this->pageClass === null ? $this->address : $this->addressOfThePage($request, $this->pageClass);
        $newTab = $this->pageClass === null && $this->isOfAnotherSite($request);

        return '<a class="trama-link" href="'.e($href).'"'.($newTab ? ' target="_blank" rel="noopener noreferrer"' : '').'>'.$inner.'</a>';
    }

    /**
     * The address of the page, from the routes of the panel the request draws for, checked as openInPage() is.
     *
     * @param  class-string<Page>  $pageClass
     */
    private function addressOfThePage(Request $request, string $pageClass): string
    {
        $panelClass = PanelRoutes::panelClassDrawnFor($request)
            ?? throw new LogicException("The link of {$this->named} leads to the page [{$pageClass}], and is drawn where no panel is: a page has its address in the routes of a panel, and a link to it is drawn in that panel.");

        return app(PageAddresses::class)->of($panelClass, new OpenInPage($pageClass, $this->values), "The link of {$this->named}");
    }

    /** Whether the address is written whole to a site other than the one the panel answers on. */
    private function isOfAnotherSite(Request $request): bool
    {
        $cleaned = self::cleaned($this->address);

        if (! str_starts_with($cleaned, '//') && ! in_array(self::schemeOf($this->address), ['http', 'https'], true)) {
            return false;
        }

        $host = parse_url(str_starts_with($cleaned, '//') ? 'https:'.$cleaned : $cleaned, PHP_URL_HOST);

        return ! is_string($host) || strtolower($host) !== strtolower($request->getHost());
    }

    /**
     * The scheme of an address as a browser reads it, in small letters, or
     * null for an address with none: the spaces and controls around it, and
     * a tab or a new line inside it, are not read by a browser.
     */
    private static function schemeOf(string $address): ?string
    {
        return preg_match('/^([a-z][a-z0-9+.\-]*):/i', self::cleaned($address), $scheme) === 1 ? strtolower($scheme[1]) : null;
    }

    /** The address with what a browser takes away before it reads it. */
    private static function cleaned(string $address): string
    {
        return (string) preg_replace('/[\t\n\r]/', '', trim($address, "\x00..\x20"));
    }
}
