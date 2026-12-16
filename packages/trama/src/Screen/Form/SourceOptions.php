<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Request;
use LogicException;
use Trama\Answered;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\Criteria;
use Trama\Data\CursorPagination;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Pagination;
use Trama\Data\Ref;
use Trama\Data\Source;
use Trama\Screen\Http\PerRequest;
use Trama\Screen\Piece\Missing;
use Trama\Texts;

/**
 * Reads the options of a select from its source: one call, for the first
 * page, at the page size its source says, or with no size, for the API to
 * answer its own default. It never follows the pages.
 *
 * What a source answered is kept with the request, and with nothing else: two
 * selects of one request that ask the same source share one call, and the next
 * request asks again. A source that fails leaves the select with no option and
 * a line that says so; a token the API refused goes up, as everywhere.
 *
 * @internal
 */
final readonly class SourceOptions
{
    public function __construct(private Translator $translator) {}

    /**
     * Gives a select whose options come from a source the options the source
     * answers. Nothing is done to a select with a list written in the code.
     *
     * @param  Source<Model>  $source  the source the select names, built for whoever is there
     * @param  DataContext<Model>  $context  the context of the page or of the block that shows the select
     * @param  string  $scope  what tells apart who asks: the same source answers each panel for its own person
     * @param  Request  $request  the request what was answered is kept with
     */
    public function read(SelectField $select, Source $source, DataContext $context, string $scope, Request $request): void
    {
        $from = $select->optionsSource();

        if ($from === null) {
            return;
        }

        try {
            // No size: the source asks with its own, or with none. Read once, failed once: the next select that asks the
            // same thing is not asked again in this request.
            $answered = PerRequest::once($request, 'options.'.$scope.'|'.$from->sourceClass, static fn (): ModelCollection => $source->list($context, new Criteria));
        } catch (UnauthenticatedException $refused) {
            throw $refused;
        } catch (ApiException) {
            $answered = false;
        }

        if ($answered === false) {
            $select->optionsRead([], $this->text('unreadable'));

            return;
        }

        $options = [];
        $format = $select->resolvedFormat();

        foreach ($answered->items as $record) {
            $options[$this->part($record, $from, $from->value, true)] = $format === null ? $this->part($record, $from, $from->label, false) : $this->formatted($select, $format, $record);
        }

        $select->optionsRead($options, $this->hasMore($answered->pagination, count($answered->items))
            ? (new Texts($this->translator))->get('trama::fields.select.first_ones', ['count' => (string) count($options)])
            : null);
    }

    /**
     * Whether the source said there are more than it answered: a total
     * larger than the page, or a next page. A source with no pagination
     * answered everything.
     */
    private function hasMore(Pagination|CursorPagination|null $pagination, int $answered): bool
    {
        return match (true) {
            $pagination instanceof Pagination => $pagination->total > $answered,
            $pagination instanceof CursorPagination => $pagination->next !== null,
            default => false,
        };
    }

    /**
     * One property of a record, as the text of an option: a text or a number
     * as it is, a reference by its id for a value and by its label for a
     * label. A record with no such property is a fault of whoever named it.
     */
    private function part(Model $record, SelectOptionsFrom $from, string $name, bool $isValue): string
    {
        $value = data_get($record, $name);

        return match (true) {
            is_string($value) => $value,
            is_int($value), is_float($value) => (string) $value,
            is_bool($value) => $value ? 'true' : 'false',
            $value instanceof Ref => $isValue ? $value->id : $value->label,
            default => throw new LogicException("A select takes its options from [{$from->sourceClass}], and a record of it, a [".$record::class."], has no [{$name}] that is a text, a number or a reference."),
        };
    }

    /**
     * The label the function of format() wrote for a record: a text, or the
     * short dash of a missing one.
     */
    private function formatted(SelectField $select, \Closure $format, Model $record): string
    {
        $label = $format($record);

        if ($label !== null && ! is_string($label)) {
            throw Answered::refusal("The select [{$select->name}] has a format whose function", 'a text or null', $label);
        }

        return $label === null || $label === '' ? Missing::dash() : $label;
    }

    private function text(string $key): string
    {
        return (new Texts($this->translator))->get("trama::fields.select.{$key}");
    }
}
