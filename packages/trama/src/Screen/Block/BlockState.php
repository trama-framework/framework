<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\ConflictException;
use Trama\Data\Api\ForbiddenException;
use Trama\Data\Api\NotFoundException;
use Trama\Data\Api\ValidationException;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateViewData;

/**
 * Draws what a block shows, in its own place, instead of what it reads: that
 * it is empty, that the API failed, that a middleware refused it. One frame
 * for the three, the empty state inherited from Filament, which a table draws
 * too when it has no rows (components/state.blade.php).
 *
 * When the API failed, the person reads the message the API wrote when it tells them what
 * happened: a validation, a permission, a record that is not there, a
 * conflict. Anything else, a status nobody expects or no answer at all, is a
 * generic message with the code of the request, to quote to support. Never
 * the technical message. Always with a button that asks again for the block.
 *
 * @internal
 */
final readonly class BlockState
{
    public function __construct(
        private Factory $view,
        private Translator $translator,
        private IconRenderer $icons,
    ) {}

    /**
     * The API failed.
     *
     * @param  string  $code  the trace id of the request, which every line of its log and every call to an API carry
     * @param  ?string  $referenceEvent  for a block of a shared reference, the event that loads every block of it again
     */
    public function failed(ApiException $failed, string $code, ?string $referenceEvent = null): View
    {
        $told = $failed instanceof ValidationException || $failed instanceof ForbiddenException || $failed instanceof NotFoundException || $failed instanceof ConflictException;

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::block.failed';

        return $this->view->make($view, ['data' => new FailedBlockViewData(
            icon: $this->icons->render(Icon::ExclamationTriangle, IconSize::Large),
            message: $told && $failed->getMessage() !== '' ? $failed->getMessage() : $this->text('failed'),
            help: $told ? null : $this->text('failed_help'),
            code: $told ? null : $code,
            tryAgain: $this->text('try_again'),
            referenceEvent: $referenceEvent,
        )]);
    }

    /** The empty state the page wrote, for a block whose record is not there. */
    public function empty(EmptyState $state): View
    {
        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::block.empty';

        return $this->view->make($view, ['data' => EmptyStateViewData::of($state)]);
    }

    /** A middleware of the page refused the block: the person has no access to it. */
    public function refused(): View
    {
        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::block.refused';

        return $this->view->make($view, ['data' => new RefusedBlockViewData($this->icons->render(Icon::LockClosed, IconSize::Large))]);
    }

    private function text(string $key): string
    {
        $text = $this->translator->get("trama::layout.block.{$key}");

        return is_string($text) ? $text : $key;
    }
}
