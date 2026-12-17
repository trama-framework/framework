<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\MessageBag;
use LogicException;
use Throwable;
use Trama\Answered;
use Trama\Data\Api\ConflictException;
use Trama\Data\Api\ForbiddenException;
use Trama\Data\Api\NotFoundException;
use Trama\Data\Api\ValidationException;
use Trama\Screen\Form\Field;
use Trama\Screen\NextStep\Back;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\OpenInModal;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\NextStep\OpenInSlideOver;
use Trama\Screen\NextStep\PageAddresses;
use Trama\Screen\Notification\Notification;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Page\PageOver;
use Trama\Screen\Panel\PanelRoutes;

/**
 * What a block does with what a method of a project answered, the method of
 * a submit of a form or submit() of an action: the one place where a next
 * step is taken, and where what the method threw is told to the person.
 *
 * A step that leaves carries its notification to the page it leads to. A
 * step that stays shows it, and reloads the block it came from, the blocks
 * it names, or the whole page; on a page opened over another, the block
 * under it that opened that page reloads too. A step that opens a page over
 * this one opens it. A failure stays: a validation marks the fields, a
 * refusal is a notification with the message of the API, anything else a
 * notification with the code of the request. A defect of the project, a
 * LogicException, goes up.
 *
 * @internal
 */
trait TakesNextSteps
{
    /** The event that leaves the page: back, or to an address, with the notification the next page shows. */
    public const string LEAVE_EVENT = 'trama-leave';

    /** The event that opens a page over this one, with what the server signed. */
    public const string OPEN_OVER_EVENT = 'trama-open-over';

    /** The event that closes the page opened over this one. */
    public const string CLOSE_OVER_EVENT = 'trama-close-over';

    /**
     * Runs a method of a project that writes, once, and answers its step, or
     * null when it failed and the person was told. A validation marks the
     * fields named, by $marks.
     *
     * @param  Closure(): mixed  $method
     * @param  list<Field<object>>  $fields  the fields a validation may mark
     * @param  Closure(string): string  $errorKey  what the messages of a field are kept under
     * @param  string  $what  the method, as a refusal names it: "The submit [Save] of a form of the page [...]"
     */
    final protected function answerOf(Closure $method, array $fields, Closure $errorKey, string $what): ?NextStep
    {
        try {
            $step = $this->askOnce($method);
        } catch (BlockStopped) {
            // Its session ended while it worked, and its middleware sent the person elsewhere.
            return null;
        } catch (ValidationException $invalid) {
            $this->markTheFields($fields, $invalid, $errorKey);

            return null;
        } catch (ForbiddenException|NotFoundException|ConflictException $refused) {
            $this->notify(Notification::ofFailure($refused, $this->traceId()));

            return null;
        } catch (LogicException $defect) {
            // A defect of the project, such as a refusal of Trama: it is for whoever writes the page.
            throw $defect;
        } catch (Throwable $failed) {
            // Anything else: the person is told something went wrong, with the code of the request, and the log has the rest.
            $this->make(ExceptionHandler::class)->report($failed);
            $this->notify(Notification::ofFailure($failed, $this->traceId()));

            return null;
        }

        if (! $step instanceof NextStep) {
            throw Answered::refusal("{$what} has a method that", 'a next step', $step, 'It answers $nextStep->doNothing(), or another step of the factory of next steps.');
        }

        return $step;
    }

    /**
     * Takes a step. A step that stays reloads, besides the blocks it names,
     * this block when $reloadsItself, and on a page opened over another the
     * block under it that opened that page.
     *
     * @param  string  $where  where the step was answered, as a refusal says it
     */
    final protected function take(NextStep $step, string $where, bool $reloadsItself): void
    {
        $positions = $this->placesOf($step, $where);

        if ($step instanceof OpenInPage) {
            $this->dispatch(self::LEAVE_EVENT, url: $this->make(PageAddresses::class)->of($this->panelOfTheBlock(), $step, $where), notification: $step->notification);

            return;
        }

        if ($step instanceof Back) {
            // On a page opened over another, back is the page under it: the one over it closes.
            if ($this->layer !== '') {
                $this->dispatch(self::CLOSE_OVER_EVENT);
                $this->notifyOf($step);

                return;
            }

            $this->dispatch(self::LEAVE_EVENT, back: true, home: $this->home(), notification: $step->notification);

            return;
        }

        if ($step instanceof OpenInModal || $step instanceof OpenInSlideOver) {
            $over = $this->make(PageOver::class)->sign($this->panelOfTheBlock(), $step, $this->layer === '' ? $this->position : $this->opener, $where, $this->make(PageAddresses::class));
            $this->dispatch(self::OPEN_OVER_EVENT, over: $over);
            $this->notifyOf($step);

            return;
        }

        if (! $step instanceof DoNothing) {
            throw new LogicException("{$where} answered a [".$step::class.'], a next step Trama does not know. A step is built with the factory of next steps.');
        }

        if ($reloadsItself) {
            $positions[] = $this->position;
        }

        if ($step->pageReloaded) {
            $this->dispatch(self::pageReloadEvent($this->layer));
        } else {
            foreach (array_unique($positions) as $position) {
                $this->dispatch(self::reloadEvent($position, $this->layer));
            }
        }

        // The block under a page opened over it, that opened it, shows what changed.
        if ($this->layer !== '' && $this->opener >= 0) {
            $this->dispatch(self::reloadEvent($this->opener));
        }

        $this->notifyOf($step);
    }

    /** The notification a step says, shown on the page that stays. */
    private function notifyOf(NextStep $step): void
    {
        if ($step->notification !== null) {
            $this->notify(Notification::said($step->notification));
        }
    }

    /**
     * The places, on the page, of the blocks a step names to reload. A case
     * no block of the page has is refused.
     *
     * @return list<int>
     */
    private function placesOf(NextStep $step, string $where): array
    {
        $blocks = $this->blocksOfThePage();
        $places = [];

        foreach ($step->blocksReloaded as $name) {
            $place = array_find_key($blocks, static fn (TableBlock|DisplayBlock|FormBlock|ActionsBlock $block): bool => $block->name === $name);

            if ($place === null) {
                $named = array_map(static fn (TableBlock|DisplayBlock|FormBlock|ActionsBlock $block): string => $block->name === null ? '' : PageLayout::nameOf($block->name), $blocks);
                $known = implode(', ', array_filter($named, static fn (string $name): bool => $name !== ''));
                $asked = PageLayout::nameOf($name);

                throw new LogicException("{$where} reloads the block [{$asked}], and the page has no block with that name. Its named blocks: ".($known === '' ? 'none' : $known).". A block is named with ->name({$asked}).");
            }

            $places[] = $place;
        }

        return $places;
    }

    /**
     * The API answered that the data is not valid: each field is marked with
     * the messages the API wrote for it. A message for a field that is not
     * there goes in a notification, with the message of the API.
     *
     * @param  list<Field<object>>  $fields
     * @param  Closure(string): string  $errorKey
     */
    private function markTheFields(array $fields, ValidationException $invalid, Closure $errorKey): void
    {
        $names = array_map(static fn (Field $field): string => $field->name, $fields);
        $elsewhere = [];

        foreach ($invalid->error->fields as $name => $messages) {
            foreach ($messages as $message) {
                if (in_array($name, $names, true)) {
                    $this->addError($errorKey($name), $message);
                } else {
                    $elsewhere[] = $message;
                }
            }
        }

        // Nothing to mark, or something the fields cannot mark: the person is told all the same.
        if ($elsewhere !== [] || array_intersect(array_keys($invalid->error->fields), $names) === []) {
            $this->notify(Notification::ofFailure($invalid, $this->traceId(), $elsewhere));
        }
    }

    /**
     * The messages under each field, by its name.
     *
     * @param  list<Field<object>>  $fields
     * @param  Closure(string): string  $errorKey
     * @return array<string, list<string>>
     */
    private function errorsOf(array $fields, Closure $errorKey): array
    {
        $bag = $this->getErrorBag();
        $errors = [];

        foreach ($fields as $field) {
            $errors[$field->name] = $bag instanceof MessageBag ? array_values(array_filter($bag->get($errorKey($field->name)), is_string(...))) : [];
        }

        return $errors;
    }

    /** Shows a notification on the page, which stays. */
    private function notify(Notification $notification): void
    {
        $this->dispatch(Notification::EVENT, ...$notification->payload());
    }

    /**
     * The home of the panel, from the root of the site: where going back
     * leads when the tab has no page of the panel to go back to.
     */
    private function home(): string
    {
        return $this->make(UrlGenerator::class)->route(PanelRoutes::named(PanelRoutes::key($this->make($this->panelOfTheBlock())), 'home'), [], false);
    }
}
