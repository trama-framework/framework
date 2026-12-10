<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * What happened in one request of a panel: the opening of a page, or the
 * update of one block. Trama fills it as it works, and it is read-only for
 * whoever receives it. A plugin receives it in footer() and
 * in sidebarFooter().
 *
 * Who is signed in is here as a summary with no token.
 *
 * The query, the headers and the blocks are kept only for a page that is
 * drawn. For a login, for its return, and in a record that waited in the
 * session, they come empty: a query can carry a code or a token, and nothing
 * of the kind is ever kept in a session.
 */
final readonly class RequestRecord
{
    /**
     * @param  string  $traceId  the code of the request, the same on every line of the log and on every call to an API
     * @param  string  $method  the HTTP method of the request
     * @param  string  $address  the path that was asked for, without its query: a query can carry a code or a token, as the return of a login does
     * @param  ?string  $panelClass  the panel the request is for
     * @param  ?string  $pageClass  the page, or null on a screen that is not a page, such as the gallery
     * @param  ?string  $block  the block that was updated, or null on the opening of a page
     * @param  float  $durationMs  how long the request took, up to the moment the record was read
     * @param  list<MiddlewareStep>  $middleware  each middleware declared for the page that ran, and what it answered
     * @param  ?SignedIn  $signedIn  who is signed in to the panel, or null for nobody
     * @param  list<ApiCall>  $apiCalls  the calls made to an API, in the order they were made
     * @param  list<LogLine>  $logs  the lines Trama wrote to the log
     * @param  list<RequestRecord>  $ledHere  the redirects that led to this page, oldest first
     * @param  RequestEnd  $end  how the request ended: it drew, or it sent the person elsewhere
     * @param  string  $query  the query of the request as text, as it is in the address ("page=2&sort=name"). Empty when there was none, on the update of a block, and where it is never kept
     * @param  array<string, string>  $headers  the headers of the request, by name, of this list only: Accept, Accept-Language, Content-Type, User-Agent, Referer with its path only, X-Livewire. Empty on the update of a block, which shares the ones of its page, and where they are never kept
     * @param  ?BlockCall  $asked  on the update of a block, the method that was asked of it. Null on the opening of a page, and on an update that called no method
     * @param  ?SessionEnd  $sessionEnded  why the session the person had stopped being good, when that was found out in this request. Null when no session ended, and for someone who never signed in. It says nothing of who is signed in: both can be true of one request
     * @param  list<BlockRun>  $blocks  each block that ran while the page opened, in order, with its time and its calls. Empty on the update of a block, which is the record of that block alone
     * @param  int  $blocksApart  how many blocks of the page load apart, when they are seen: each is a request, and a record, of its own. Zero on the update of a block
     */
    public function __construct(
        public string $traceId,
        public string $method,
        public string $address,
        public ?string $panelClass,
        public ?string $pageClass,
        public ?string $block,
        public float $durationMs,
        public array $middleware,
        public ?SignedIn $signedIn,
        public array $apiCalls,
        public array $logs,
        public array $ledHere,
        public RequestEnd $end,
        public string $query = '',
        public array $headers = [],
        public ?BlockCall $asked = null,
        public array $blocks = [],
        public ?SessionEnd $sessionEnded = null,
        public int $blocksApart = 0,
    ) {}
}
