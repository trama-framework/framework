<?php

declare(strict_types=1);

namespace Trama\Screen\Plugin;

use DateTimeImmutable;
use Exception;
use Illuminate\Http\Request;
use Trama\Data\User;
use Trama\Record\ApiCall;
use Trama\Record\Drawn;
use Trama\Record\LogLine;
use Trama\Record\MiddlewareAnswer;
use Trama\Record\MiddlewarePlace;
use Trama\Record\MiddlewareStep;
use Trama\Record\NotReached;
use Trama\Record\Passed;
use Trama\Record\Redirected;
use Trama\Record\Refused;
use Trama\Record\RequestRecord;
use Trama\Record\SentElsewhere;
use Trama\Record\SessionEnd;
use Trama\Record\SignedIn;
use Trama\Record\Unknown;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelRoutes;

/**
 * The way that led to a page. A request a middleware answered with a redirect
 * is never drawn, so its record waits in the session of Laravel, and the next
 * page of the panel that draws takes it from there and shows it above its
 * own. Only the redirects that led to that page wait, never a history: the
 * list is short, and it is forgotten when it is taken.
 *
 * It is used only in debug mode, for a panel that names the debug plugin.
 * What waits is plain values with no token: a record has none.
 *
 * @internal
 */
final readonly class LedHere
{
    /** The most redirects that wait. A loop of redirects does not grow past it. */
    private const int LONGEST = 5;

    public function keep(Request $request, Panel $panel, RequestRecord $record): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $waiting = $request->session()->get(self::key($panel));

        $request->session()->put(self::key($panel), array_slice([...(is_array($waiting) ? array_values($waiting) : []), $this->plain($record)], -self::LONGEST));
    }

    /**
     * The records that waited, oldest first. They are forgotten here.
     *
     * @return list<RequestRecord>
     */
    public function take(Request $request, Panel $panel): array
    {
        if (! $request->hasSession()) {
            return [];
        }

        $waiting = $request->session()->pull(self::key($panel));
        $records = [];

        foreach (is_array($waiting) ? $waiting : [] as $plain) {
            if (is_array($plain) && ($record = $this->record($plain)) !== null) {
                $records[] = $record;
            }
        }

        return $records;
    }

    /**
     * Forgets what waits for a panel: when the person signs out, the next
     * page that draws may be of another person in the same browser.
     */
    public function forget(Request $request, Panel $panel): void
    {
        if ($request->hasSession()) {
            $request->session()->forget(self::key($panel));
        }
    }

    public static function key(Panel $panel): string
    {
        return 'trama.led-here.'.PanelRoutes::key($panel);
    }

    /**
     * @return array<string, mixed>
     */
    private function plain(RequestRecord $record): array
    {
        return [
            'trace_id' => $record->traceId,
            'method' => $record->method,
            'address' => $record->address,
            'panel' => $record->panelClass,
            'page' => $record->pageClass,
            'block' => $record->block,
            'duration_ms' => $record->durationMs,
            'middleware' => array_map(fn (MiddlewareStep $step): array => [
                'name' => $step->name,
                'declared_in' => $step->declaredIn->value,
                'answer' => $this->plainAnswer($step->answer),
            ], $record->middleware),
            'signed_in' => $record->signedIn === null ? null : [
                'id' => $record->signedIn->user->id,
                'name' => $record->signedIn->user->name,
                'email' => $record->signedIn->user->email,
                'username' => $record->signedIn->user->username,
                'scopes' => $record->signedIn->scopes,
                'expires_at' => $record->signedIn->expiresAt?->format(DATE_ATOM),
            ],
            'api_calls' => array_map(static fn (ApiCall $call): array => [
                'source' => $call->source,
                'method' => $call->method,
                'path' => $call->path,
                'status' => $call->status,
                'duration_ms' => $call->durationMs,
                'tries' => $call->tries,
                'problem' => $call->problem,
                'span_ids' => $call->spanIds,
            ], $record->apiCalls),
            // A reason, which says nothing of a person.
            'session_ended' => $record->sessionEnded?->name,
            'end' => $record->end instanceof SentElsewhere ? ['kind' => 'sent_elsewhere', 'to' => $record->end->to] : ['kind' => 'drawn'],
            'logs' => array_map(static fn (LogLine $line): array => [
                'level' => $line->level,
                'event' => $line->event,
                'fields' => $line->fields,
            ], $record->logs),
        ];
    }

    /**
     * The record of what waited, or null when it is not one. What comes back
     * from the session is checked as anything that was kept outside.
     *
     * @param  array<mixed>  $plain
     */
    private function record(array $plain): ?RequestRecord
    {
        if (! is_string($plain['trace_id'] ?? null) || ! is_string($plain['method'] ?? null) || ! is_string($plain['address'] ?? null)) {
            return null;
        }

        $middleware = [];

        // A step that does not have the shape of a step is not dropped alone: the whole record is not one.
        foreach ($this->rows($plain['middleware'] ?? null) as $step) {
            $place = is_string($step['declared_in'] ?? null) ? MiddlewarePlace::tryFrom($step['declared_in']) : null;
            $answer = $this->answer($step['answer'] ?? null);

            if (! is_string($step['name'] ?? null) || $place === null || $answer === null) {
                return null;
            }

            $middleware[] = new MiddlewareStep($step['name'], $place, $answer);
        }

        $apiCalls = [];

        foreach ($this->rows($plain['api_calls'] ?? null) as $call) {
            if (is_string($call['source'] ?? null) && is_string($call['method'] ?? null) && is_string($call['path'] ?? null) && is_int($call['status'] ?? null) && is_int($call['tries'] ?? null)) {
                $apiCalls[] = new ApiCall(
                    $call['source'],
                    $call['method'],
                    $call['path'],
                    $call['status'],
                    $this->milliseconds($call['duration_ms'] ?? null),
                    $call['tries'],
                    is_string($call['problem'] ?? null) ? $call['problem'] : null,
                    array_values(array_filter(is_array($call['span_ids'] ?? null) ? $call['span_ids'] : [], is_string(...))),
                );
            }
        }

        $logs = [];

        foreach ($this->rows($plain['logs'] ?? null) as $line) {
            if (is_string($line['level'] ?? null) && is_string($line['event'] ?? null)) {
                $fields = [];

                foreach (is_array($line['fields'] ?? null) ? $line['fields'] : [] as $name => $value) {
                    if (is_scalar($value) || $value === null) {
                        $fields[(string) $name] = $value;
                    }
                }

                $logs[] = new LogLine($line['level'], $line['event'], $fields);
            }
        }

        $end = $plain['end'] ?? null;
        $end = match (true) {
            is_array($end) && ($end['kind'] ?? null) === 'drawn' => new Drawn,
            is_array($end) && ($end['kind'] ?? null) === 'sent_elsewhere' && is_string($end['to'] ?? null) => new SentElsewhere($end['to']),
            default => null,
        };

        if ($end === null) {
            return null;
        }

        return new RequestRecord(
            traceId: $plain['trace_id'],
            method: $plain['method'],
            address: $plain['address'],
            panelClass: is_string($plain['panel'] ?? null) ? $plain['panel'] : null,
            pageClass: is_string($plain['page'] ?? null) ? $plain['page'] : null,
            block: is_string($plain['block'] ?? null) ? $plain['block'] : null,
            durationMs: $this->milliseconds($plain['duration_ms'] ?? null),
            middleware: $middleware,
            signedIn: $this->signedIn($plain['signed_in'] ?? null),
            apiCalls: $apiCalls,
            logs: $logs,
            ledHere: [],
            end: $end,
            sessionEnded: $this->sessionEnd($plain['session_ended'] ?? null),
        );
    }

    /** Why a session ended, out of what waited, or null when it says none. */
    private function sessionEnd(mixed $plain): ?SessionEnd
    {
        return array_find(SessionEnd::cases(), static fn (SessionEnd $why): bool => $why->name === $plain);
    }

    /**
     * An answer as it waits: its kind, and what that kind has.
     *
     * @return array{kind: string, to?: string, status?: int}
     */
    private function plainAnswer(MiddlewareAnswer $answer): array
    {
        return match (true) {
            $answer instanceof Redirected => ['kind' => 'redirected', 'to' => $answer->to],
            $answer instanceof Refused => ['kind' => 'refused', 'status' => $answer->status],
            $answer instanceof Passed => ['kind' => 'passed'],
            $answer instanceof NotReached => ['kind' => 'not_reached'],
            default => ['kind' => 'unknown'],
        };
    }

    /** The answer of what waited, or null when it does not have the shape of one. */
    private function answer(mixed $plain): ?MiddlewareAnswer
    {
        if (! is_array($plain) || ! is_string($plain['kind'] ?? null)) {
            return null;
        }

        return match ($plain['kind']) {
            'passed' => new Passed,
            'redirected' => is_string($plain['to'] ?? null) ? new Redirected($plain['to']) : null,
            'refused' => is_int($plain['status'] ?? null) ? new Refused($plain['status']) : null,
            'not_reached' => new NotReached,
            'unknown' => new Unknown,
            default => null,
        };
    }

    private function signedIn(mixed $plain): ?SignedIn
    {
        $email = is_array($plain) && is_string($plain['email'] ?? null) && $plain['email'] !== '' ? $plain['email'] : null;
        $username = is_array($plain) && is_string($plain['username'] ?? null) && $plain['username'] !== '' ? $plain['username'] : null;

        if (! is_array($plain) || ! is_string($plain['id'] ?? null) || ! is_string($plain['name'] ?? null) || ($email === null && $username === null)) {
            return null;
        }

        try {
            $expiresAt = is_string($plain['expires_at'] ?? null) ? new DateTimeImmutable($plain['expires_at']) : null;
        } catch (Exception) {
            $expiresAt = null;
        }

        return new SignedIn(
            new User($plain['id'], $plain['name'], $email, $username),
            array_values(array_filter(is_array($plain['scopes'] ?? null) ? $plain['scopes'] : [], is_string(...))),
            $expiresAt,
        );
    }

    /**
     * @return list<array<mixed>>
     */
    private function rows(mixed $kept): array
    {
        return array_values(array_filter(is_array($kept) ? $kept : [], is_array(...)));
    }

    private function milliseconds(mixed $kept): float
    {
        return is_int($kept) || is_float($kept) ? (float) $kept : 0.0;
    }
}
