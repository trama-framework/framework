<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * One call to an API, with its repetitions counted in.
 *
 * The query and the headers are kept only for a call a source makes. For a
 * call an authenticator makes, and in a record that waited in the session,
 * they come empty: the query of a login can carry a code or a token, and
 * nothing of the kind is ever kept in a session.
 */
final readonly class ApiCall
{
    /**
     * @param  string  $source  the class of the source that made the call
     * @param  string  $method  the HTTP method
     * @param  string  $path  the path that was asked for, without its query
     * @param  int  $status  the status of the last answer, or 0 when the API did not answer
     * @param  float  $durationMs  how long it took, every try and every wait counted
     * @param  int  $tries  how many times it was tried: 1 when it was not repeated
     * @param  ?string  $problem  the message the API answered when it refused, or null when it did not refuse
     * @param  list<string>  $spanIds  the span id each try carried in its traceparent, in order: what ties the call to the logs of the API
     * @param  string  $query  the query that was sent, as text ("page=2&order_by=name"), with the value of each name the contract of the API declares hidden replaced by "[hidden]". Empty when there was none, and where it is never kept
     * @param  array<string, string>  $sentHeaders  what was sent in the last try, by name, with the values Trama itself set: Accept, Content-Type, traceparent. Never Authorization, and never a header or a value of the contract
     * @param  array<string, string>  $answerHeaders  what came back in the last answer, by name: Content-Type, Retry-After, Link, and the ones that tell a limit of rate
     * @param  ?ApiAnswer  $answer  a summary of what the API answered: a ListAnswer or a RecordAnswer. Null for a call that failed or was not answered, whose problem is already here, for a call an authenticator makes, and in a record that waited in the session
     */
    public function __construct(
        public string $source,
        public string $method,
        public string $path,
        public int $status,
        public float $durationMs,
        public int $tries,
        public ?string $problem,
        public array $spanIds = [],
        public string $query = '',
        public array $sentHeaders = [],
        public array $answerHeaders = [],
        public ?ApiAnswer $answer = null,
    ) {}
}
