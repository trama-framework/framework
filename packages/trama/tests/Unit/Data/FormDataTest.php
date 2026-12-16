<?php

declare(strict_types=1);

use Trama\Data\FormData;
use Trama\Data\FormDataException;

enum FormDataDirection: string
{
    case Ascending = 'asc';
    case Descending = 'desc';
}

function formData(): FormData
{
    return new FormData([
        'name' => 'Ada',
        'age' => '36',
        'discount' => '2.5',
        'blocked' => false,
        'notes' => null,
        'direction' => 'desc',
        'tags' => ['a', 'b'],
        'billingAddress' => ['zipCode' => '1000-100'],
    ]);
}

it('reads each value as the type asked', function (): void {
    expect(formData()->string('name'))->toBe('Ada')
        ->and(formData()->string('notes'))->toBe('')
        ->and(formData()->int('age'))->toBe(36)
        ->and(formData()->float('discount'))->toBe(2.5)
        ->and(formData()->float('age'))->toBe(36.0)
        ->and(formData()->bool('blocked'))->toBeFalse()
        ->and(formData()->array('tags'))->toBe(['a', 'b'])
        ->and(formData()->enum('direction', FormDataDirection::class))->toBe(FormDataDirection::Descending);
});

it('reaches a nested value with a dot', function (): void {
    expect(formData()->string('billingAddress.zipCode'))->toBe('1000-100')
        ->and(formData()->array('billingAddress'))->toBe(['zipCode' => '1000-100']);
});

it('answers a changed copy, and writes inside a nested object with a dot', function (): void {
    $before = formData();
    $after = $before->with('name', 'Grace')->with('billingAddress.city', 'Porto')->with('shipping.city', 'Lisbon');

    expect($after->string('name'))->toBe('Grace')
        ->and($after->all()['billingAddress'])->toBe(['zipCode' => '1000-100', 'city' => 'Porto'])
        ->and($after->string('shipping.city'))->toBe('Lisbon')
        ->and($before->string('name'))->toBe('Ada');
});

it('refuses a name the form does not have, naming the ones it has', function (): void {
    expect(fn () => formData()->string('email'))
        ->toThrow(LogicException::class, 'The form has no value named [email]. Its values: name, age, discount, blocked, notes, direction, tags, billingAddress.zipCode. Write the name as the field of the form has it.');
});

it('never invents a value of another type', function (): void {
    expect(fn () => formData()->int('name'))
        ->toThrow(FormDataException::class, "The value [name] of the form is not a whole number: it is the string ['Ada'].")
        ->and(fn () => formData()->float('name'))->toThrow(FormDataException::class, 'is not a number')
        ->and(fn () => formData()->bool('name'))->toThrow(FormDataException::class, 'is not a yes or no')
        ->and(fn () => formData()->string('tags'))->toThrow(FormDataException::class, 'The value [tags] of the form is not a text: it is array.')
        ->and(fn () => formData()->array('name'))->toThrow(FormDataException::class, 'is not a list')
        ->and(fn () => formData()->enum('name', FormDataDirection::class))->toThrow(FormDataException::class, 'is not a case of '.FormDataDirection::class);
});
