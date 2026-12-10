<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use LogicException;
use Trama\ConfigException;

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
    public function of(Table $table): TableConfig
    {
        if (method_exists($table, 'pageSize')) {
            throw new LogicException('The table ['.$table::class.'] has pageSize(). The size of a page is written in config(): $config->request->pageSize(...).');
        }

        try {
            $config = $table->config(new TableConfig);
        } catch (ConfigException $refused) {
            throw new LogicException('The table ['.$table::class.'] wrote a choice that makes no sense in config(): '.$refused->getMessage(), previous: $refused);
        }

        $this->checkTheSizes($table, $config);

        return $config;
    }

    /** The size of a page is one of the sizes the person may choose, when they choose. */
    private function checkTheSizes(Table $table, TableConfig $config): void
    {
        $sizes = $config->pagination->resolvedSizes();

        if ($sizes === []) {
            return;
        }

        $size = $config->request->resolvedPageSize();

        if (! in_array($size, $sizes, true)) {
            throw new LogicException('The table ['.$table::class."] has a page of {$size} records, which is not one of the sizes a person may choose (".implode(', ', $sizes).'). Write it among them in $config->pagination->sizes([...]).');
        }
    }
}
