<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use BackedEnum;
use Illuminate\Support\Arr;
use LogicException;
use Trama\Data\Model;
use Trama\Data\Ref;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Action\CancelAction;
use Trama\Screen\Action\SubmitAction;
use Trama\Screen\Block\FormBlock;
use Trama\Screen\Block\Tab;
use Trama\Screen\Block\TabsBlock;

/**
 * Reads what a page wrote of a form, and refuses what makes no sense: its
 * fields and its buttons. And the values of the form: the ones it starts
 * with, empty or read from its record, each field by its name, and the ones
 * the browser sent, of which only the value of each field is kept, each
 * checked for its type.
 *
 * @internal
 */
final readonly class FormContent
{
    /**
     * The fields of the form, in the order they are drawn, the ones inside
     * tabs too.
     *
     * @return list<Field<object>>
     */
    public function fields(FormBlock $block, string $pageClass): array
    {
        return self::flat($this->layout($block, $pageClass));
    }

    /**
     * What the function of the form answered, checked: its fields, and the
     * tabs that hold some of them, in the order they are drawn.
     *
     * @return list<Field<object>|TabsBlock>
     */
    public function layout(FormBlock $block, string $pageClass): array
    {
        $answered = ($block->fields)(new FieldFactory);

        if (! is_array($answered)) {
            throw new LogicException("A form of the page [{$pageClass}] answered something that is not a list of fields. Its function returns [\$field->text('name'), ...].");
        }

        if ($answered === []) {
            throw new LogicException("A form of the page [{$pageClass}] has no field. A form has at least one: \$field->text('name').");
        }

        $fields = [];
        $layout = $this->arranged($answered, $pageClass, $fields, null);

        foreach ($fields as $at => $field) {
            foreach (array_slice($fields, 0, $at) as $other) {
                if ($other->name === $field->name) {
                    throw new LogicException("A form of the page [{$pageClass}] has two fields named [{$field->name}]. A field is bound to the property of the record with its name, so a name is of one field.");
                }

                if (str_starts_with($other->name, $field->name.'.') || str_starts_with($field->name, $other->name.'.')) {
                    throw new LogicException("A form of the page [{$pageClass}] has the fields [{$other->name}] and [{$field->name}], and one is inside the other. A name with a dot reaches a nested object: a field is of the object or of what is inside it, not of both.");
                }
            }
        }

        return $layout;
    }

    /**
     * The fields of a layout of a form, in the order they are drawn.
     *
     * @param  list<Field<object>|TabsBlock>  $layout  checked already
     * @return list<Field<object>>
     */
    public static function flat(array $layout): array
    {
        $fields = [];

        foreach ($layout as $item) {
            if ($item instanceof Field) {
                $fields[] = $item;

                continue;
            }

            foreach ($item->tabs as $tab) {
                if ($tab instanceof Tab) {
                    /** @var list<Field<object>|TabsBlock> $inside checked already */
                    $inside = $tab->items;
                    array_push($fields, ...self::flat($inside));
                }
            }
        }

        return $fields;
    }

    /**
     * A list of a form checked: fields, and tabs of fields, at any depth.
     *
     * @param  array<array-key, mixed>  $items
     * @param  list<Field<object>>  $fields  every field met, in order
     * @param  ?string  $tab  the label of the tab the list is in, or null for the form itself
     * @return list<Field<object>|TabsBlock>
     *
     * @param-out list<Field<object>>  $fields
     */
    private function arranged(array $items, string $pageClass, array &$fields, ?string $tab): array
    {
        $where = "A form of the page [{$pageClass}]";
        $checked = [];

        foreach ($items as $item) {
            if ($item instanceof TabsBlock) {
                foreach ($item->checked($where, '$field', 'field') as $inside) {
                    $this->arranged($inside->items, $pageClass, $fields, $inside->label);
                }

                $checked[] = $item;

                continue;
            }

            if ($item instanceof Tab) {
                throw TabsBlock::tabOutside($item, $where, '$field');
            }

            if (! $item instanceof Field) {
                $in = $tab === null ? '' : " in the tab [{$tab}]";

                throw new LogicException("{$where} holds{$in} a [".get_debug_type($item)."], which is not a field. A form holds the fields its function builds with the field factory, \$field->text('name'), and the tabs that hold them, \$field->tabs([...]).");
            }

            /** @var Field<object> $item a field of a project is of the type its view data says */
            $fields[] = $item;
            $checked[] = $item;
        }

        return $checked;
    }

    /**
     * The buttons of the form, in the order they are drawn. A form with no
     * submit is refused.
     *
     * @return list<SubmitAction|CancelAction>
     */
    public function actions(FormBlock $block, string $pageClass): array
    {
        if ($block->actions === null) {
            throw new LogicException("A form of the page [{$pageClass}] has no actions(). A form draws no button of its own: write ->actions(fn (ActionFactory \$action): array => [\$action->submit('Save', \$this->save(...))]).");
        }

        $answered = ($block->actions)(new ActionFactory);

        if (! is_array($answered)) {
            throw new LogicException("A form of the page [{$pageClass}] has actions() whose function answered something that is not a list of actions. It returns [\$action->submit('Save', \$this->save(...)), \$action->cancel()].");
        }

        $actions = [];
        $submits = false;

        foreach ($answered as $action) {
            if (! $action instanceof SubmitAction && ! $action instanceof CancelAction) {
                throw new LogicException("A form of the page [{$pageClass}] has among its actions a [".get_debug_type($action).'], which is not an action of a form. Its actions are built with the action factory: $action->submit(\'Save\', $this->save(...)) and $action->cancel().');
            }

            $submits = $submits || $action instanceof SubmitAction;
            $actions[] = $action;
        }

        if (! $submits) {
            throw new LogicException("A form of the page [{$pageClass}] has no submit. A form sends its values through a button that submits: add \$action->submit('Save', \$this->save(...)) to its actions().");
        }

        return $actions;
    }

    /**
     * The values of a form that starts empty: each field with nothing in it.
     *
     * @param  list<Field<object>>  $fields
     * @return array<string, mixed>
     */
    public function empty(array $fields): array
    {
        $values = [];

        foreach ($fields as $field) {
            Arr::set($values, $field->name, $field instanceof CheckboxField ? false : '');
        }

        /** @var array<string, mixed> $values */
        return $values;
    }

    /**
     * The values of a form that starts from a record: each field with the
     * property of the record of its name, a dot reaching a nested object. A
     * name the record does not have, and a value a field does not show, are
     * refused.
     *
     * @param  list<Field<object>>  $fields
     * @return array<string, mixed>
     */
    public function of(array $fields, Model $record, string $pageClass): array
    {
        $values = [];

        foreach ($fields as $field) {
            $value = $record;

            foreach (explode('.', $field->name) as $property) {
                // A nested object that is not there has nothing inside it.
                if ($value === null) {
                    break;
                }

                if (! is_object($value) || $value instanceof Ref || ! property_exists($value, $property)) {
                    throw new LogicException("A form of the page [{$pageClass}] has the field [{$field->name}], and its record, a [".$record::class."], has no property [{$field->name}]. A field is bound to the property of the record with its name; a dot reaches a nested object: 'billingAddress.zipCode'.");
                }

                $value = $value->{$property};
            }

            $value = match (true) {
                $value instanceof Ref => $value->id,
                $value instanceof BackedEnum => $value->value,
                default => $value,
            };

            if ($value !== null && ! is_scalar($value)) {
                throw new LogicException("A form of the page [{$pageClass}] has the field [{$field->name}], and the property [{$field->name}] of its record holds a [".get_debug_type($value).'], which a field does not show. A field shows a text, a number, a yes or no, a reference or a case of an enum.');
            }

            Arr::set($values, $field->name, $this->held($field, $value));
        }

        /** @var array<string, mixed> $values */
        return $values;
    }

    /**
     * What the browser sent, checked: the value of each field of the form,
     * of the type that field holds, and nothing else. What is not of that
     * type is as if the field had been left empty.
     *
     * @param  list<Field<object>>  $fields
     * @param  array<array-key, mixed>  $sent
     * @return array<string, mixed>
     */
    public function checked(array $fields, array $sent): array
    {
        $values = [];

        foreach ($fields as $field) {
            Arr::set($values, $field->name, $this->held($field, Arr::get($sent, $field->name)));
        }

        /** @var array<string, mixed> $values */
        return $values;
    }

    /**
     * The fields marked required that were left empty: the presentation
     * validation of the form. A field that is disabled is not asked.
     *
     * @param  list<Field<object>>  $fields
     * @param  array<string, mixed>  $values  checked already
     * @return list<string> their names
     */
    public function missing(array $fields, array $values): array
    {
        $missing = [];

        foreach ($fields as $field) {
            $value = Arr::get($values, $field->name);

            if ($field->isRequired() && ! $field->isDisabled() && ($value === false || (is_string($value) && trim($value) === ''))) {
                $missing[] = $field->name;
            }
        }

        return $missing;
    }

    /**
     * A value as its field holds it: a checkbox a yes or no, a slider a
     * number, every other field a text.
     *
     * @param  Field<object>  $field
     */
    private function held(Field $field, mixed $value): mixed
    {
        if ($field instanceof CheckboxField) {
            return $value === true;
        }

        if ($field instanceof SliderField) {
            return match (true) {
                is_int($value), is_float($value) => $value,
                is_string($value) && is_numeric($value) => $value + 0,
                default => '',
            };
        }

        return match (true) {
            is_string($value) => $value,
            is_int($value), is_float($value) => (string) $value,
            is_bool($value) => $value ? 'true' : 'false',
            default => '',
        };
    }
}
