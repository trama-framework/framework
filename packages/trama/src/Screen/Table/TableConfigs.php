<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use LogicException;
use Trama\ConfigException;
use Trama\Data\Api\ApiConfigs;
use Trama\Data\ApiSource;
use Trama\Instantiator;

/**
 * Reads the configuration of a table. A choice given a value that makes no
 * sense is refused here, with the table named, and so is a table that still
 * writes the size of a page as a method of its own, which Trama would never
 * call.
 *
 * @internal
 */
final readonly class TableConfigs
{
    public function __construct(
        private Instantiator $instantiator,
        private ApiConfigs $apis,
    ) {}

    public function of(Table $table): TableConfig
    {
        if (method_exists($table, 'pageSize')) {
            throw new LogicException('The table ['.$table::class.'] has pageSize(). The size of a page is written in config(): $config->pagination->size(...).');
        }

        try {
            $config = $table->config(new TableConfig);
        } catch (ConfigException $refused) {
            throw new LogicException('The table ['.$table::class.'] wrote a choice that makes no sense in config(): '.$refused->getMessage(), previous: $refused);
        }

        $this->checkTheSizes($table, $config);

        return $config;
    }

    /**
     * The size of a page is one the person may choose, and none of them is
     * more than the API of the table answers in one page.
     */
    private function checkTheSizes(Table $table, TableConfig $config): void
    {
        $sizes = $config->pagination->resolvedSizes();

        if ($sizes === []) {
            return;
        }

        $size = $config->pagination->resolvedSize();

        if (! in_array($size, $sizes, true)) {
            throw new LogicException('The table ['.$table::class."] has a page of {$size} records, which is not one of the sizes a person may choose (".implode(', ', $sizes).'). Write it among them in $config->pagination->sizes([...]).');
        }

        $largest = $this->largestPageOf($table->source());
        $over = array_values(array_filter($sizes, static fn (int $size): bool => $largest !== null && $size > $largest));

        if ($over !== []) {
            throw new LogicException('The table ['.$table::class.'] lets the person choose a page of '.implode(', ', $over)." records, and its API answers at most {$largest} in one page.");
        }
    }

    /**
     * The most records the API of a source answers in one page, as its
     * contract says, or null for a source that does not read an API.
     *
     * @param  class-string  $sourceClass
     */
    private function largestPageOf(string $sourceClass): ?int
    {
        if (! is_subclass_of($sourceClass, ApiSource::class)) {
            return null;
        }

        return $this->apis->of($this->instantiator->make(ApiSource::contractOf($sourceClass)))->pagination->resolvedLargestSize();
    }
}
