<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * Why the session a person had stopped being good, in the request where
 * that was found out.
 */
enum SessionEnd
{
    /** The token passed its end. */
    case Expired;

    /** The token was close to its end, and the exchange for a new one failed. */
    case NotRenewed;

    /** The API refused the token in the middle of the request. */
    case Refused;
}
