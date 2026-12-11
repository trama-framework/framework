<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * The kind of text a text field takes. It tells the browser which keyboard to
 * offer on a phone and how to check what is typed; the value is still the
 * text typed, as the API receives it.
 */
enum TextType
{
    /** Any text. The default. */
    case Text;

    case Email;

    /** A secret: what is typed is not shown. */
    case Password;

    /** A number: a phone offers the keyboard of digits. */
    case Number;

    case Telephone;

    case Url;
}
