<?php

declare(strict_types=1);

namespace Trama\Screen\Notification;

use Throwable;
use Trama\Data\Api\ConflictException;
use Trama\Data\Api\ForbiddenException;
use Trama\Data\Api\NotFoundException;
use Trama\Data\Api\ValidationException;
use Trama\Texts;

/**
 * A notification of a panel: a short text over the page, that something
 * went well or that something went wrong. The one place that says what a
 * person reads of each failure of a submit: the message the API wrote when
 * it tells them what happened, a validation, a permission, a record that is
 * not there, a conflict; for anything else a generic message with the code
 * of the request, to quote to support, and never the technical message.
 *
 * @internal
 */
final readonly class Notification
{
    /** The event that shows a notification on the page that is open. */
    public const string EVENT = 'trama-notify';

    /**
     * @param  bool  $wentWrong  whether it says something went wrong: it is then heard at once, and stays until it is dismissed
     * @param  ?string  $code  the code of the request, to quote to support, or null when the text says what happened
     * @param  list<string>  $details  what is listed under the text: the messages of a validation that no field of the form shows
     */
    private function __construct(
        public string $text,
        public bool $wentWrong = false,
        public ?string $code = null,
        public array $details = [],
    ) {}

    /** What a step says with notify(). */
    public static function said(string $text): self
    {
        return new self($text);
    }

    /** Something that went wrong, which the text says, with no code to quote. */
    public static function wentWrong(string $text): self
    {
        return new self($text, true);
    }

    /**
     * What a person is told of something a submit threw.
     *
     * @param  string  $code  the trace id of the request, which every line of its log and every call to an API carry
     * @param  list<string>  $details  for a validation, the messages no field of the form shows
     */
    public static function ofFailure(Throwable $failed, string $code, array $details = []): self
    {
        if ($failed instanceof ValidationException) {
            return new self($failed->getMessage() !== '' ? $failed->getMessage() : Texts::of('trama::form.invalid'), true, null, $details);
        }

        if ($failed instanceof ForbiddenException || $failed instanceof NotFoundException || $failed instanceof ConflictException) {
            return new self($failed->getMessage() !== '' ? $failed->getMessage() : Texts::of('trama::layout.block.failed'), true);
        }

        return new self(Texts::of('trama::layout.block.failed'), true, $code);
    }

    /**
     * What the event of a notification carries to the page.
     *
     * @return array{text: string, kind: string, code: ?string, help: ?string, details: list<string>}
     */
    public function payload(): array
    {
        return [
            'text' => $this->text,
            'kind' => $this->wentWrong ? 'error' : 'success',
            'code' => $this->code,
            'help' => $this->code === null ? null : Texts::of('trama::layout.block.failed_help'),
            'details' => $this->details,
        ];
    }
}
