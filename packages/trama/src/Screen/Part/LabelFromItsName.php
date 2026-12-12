<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Trama\Data\Names;

/**
 * The label of something named after a field of a record, a field of a form
 * or a column of a table: the one given with label(), or one made from its
 * name, "billingAddress.zipCode" being "Zip code". The class has $name and,
 * through HasLabel, $label.
 *
 * @internal
 */
trait LabelFromItsName
{
    /** The label given, or one made from its name. */
    final public function resolvedLabel(): string
    {
        return $this->resolvedLabelPart()->text;
    }

    /**
     * The label with its style: the one given with label(), or one made from
     * its name.
     *
     * @internal
     */
    final public function resolvedLabelPart(): Label
    {
        return $this->label ?? new Label(Names::label($this->name));
    }
}
