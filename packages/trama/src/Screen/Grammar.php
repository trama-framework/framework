<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * The language a piece of code is written in, for its colours: the few a
 * panel shows. It is of Trama as a whole.
 */
enum Grammar
{
    /** No colours: the text as it is written. The default. */
    case Plain;

    case Json;

    case Php;

    case Sql;

    case Yaml;

    case Xml;

    case Html;

    /** A command of a shell, such as bash. */
    case Shell;

    case Markdown;
}
