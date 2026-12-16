<?php

declare(strict_types=1);

use App\Customers\Customer;
use App\GitHub\Account\Account;
use Trama\Data\Model;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\GalleryRow;
use Trama\Tests\Fixtures\Data\Group;
use Trama\Tests\Fixtures\Data\Order;

/*
 * A model is immutable. Either its class is readonly, or every property of
 * it is readonly and its computed properties, each a property with a get and
 * a declared type, have a get only. There is no set. This is kept for every
 * model of the framework, of its gallery, of the fixtures of its tests and
 * of the demo. What a get does inside is a written rule, and is not checked.
 */

/**
 * Every class under a folder that implements Model.
 *
 * @return list<class-string<Model>>
 */
function modelsUnder(string $folder): array
{
    $models = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (! $file instanceof SplFileInfo || $file->getExtension() !== 'php') {
            continue;
        }

        $code = (string) file_get_contents($file->getPathname());

        if (preg_match('/^namespace\s+([^;]+);/m', $code, $namespace) !== 1 || preg_match('/^(?:final\s+|abstract\s+|readonly\s+)*class\s+(\w+)/m', $code, $class) !== 1) {
            continue;
        }

        $name = $namespace[1].'\\'.$class[1];

        if (class_exists($name) && is_subclass_of($name, Model::class)) {
            $models[] = $name;
        }
    }

    sort($models);

    return $models;
}

/**
 * What is wrong with the shape of a model, one line for each fault; none for a model that is immutable.
 *
 * @param  class-string  $model
 * @return list<string>
 */
function faultsOfTheShapeOf(string $model): array
{
    $class = new ReflectionClass($model);

    // PHP refuses a property with a get, and one with a set, in a readonly class: nothing is left to check.
    if ($class->isReadOnly()) {
        return [];
    }

    $faults = [];

    foreach ($class->getProperties() as $property) {
        $name = '$'.$property->getName();

        if ($property->hasHook(PropertyHookType::Set)) {
            $faults[] = "{$name} has a set";
        }

        if ($property->isReadOnly()) {
            continue;
        }

        // What is not readonly is a computed property: it keeps no value of its own, has a get and says its type.
        if (! $property->isVirtual() || ! $property->hasHook(PropertyHookType::Get)) {
            $faults[] = "{$name} is not readonly, and is not a computed property with a get";
        } elseif (! $property->hasType()) {
            $faults[] = "{$name} is a computed property with no declared type";
        }
    }

    return $faults;
}

dataset('models', function (): array {
    $models = [
        ...modelsUnder(__DIR__.'/../../src'),
        ...modelsUnder(__DIR__.'/../Fixtures'),
        ...modelsUnder(__DIR__.'/../../../../demo/app'),
    ];

    return array_combine($models, array_map(static fn (string $model): array => [$model], $models));
});

it('keeps a model immutable: a readonly class, or readonly properties and computed properties with a get only', function (string $model): void {
    expect(faultsOfTheShapeOf($model))->toBe([]);
})->with('models');

it('finds the models of the framework, of the gallery, of the fixtures and of the demo', function (): void {
    expect(modelsUnder(__DIR__.'/../../src'))->toContain(GalleryCity::class, GalleryRow::class)
        ->and(modelsUnder(__DIR__.'/../Fixtures'))->toContain(Trama\Tests\Fixtures\Data\Customer::class, Group::class, Order::class)
        ->and(modelsUnder(__DIR__.'/../../../../demo/app'))->toContain(Customer::class, Account::class);
});

it('tells each fault of a shape that is not immutable', function (): void {
    $withASet = new class
    {
        public string $name {
            get => 'Ada';
            set(string $value) {
            }
        }
    };

    $notReadonly = new class
    {
        public string $name = 'Ada';

        public function __construct(public readonly string $id = '1') {}
    };

    $untyped = new class
    {
        public $label {
            get => 'Ada';
        }
    };

    $computed = new class
    {
        public function __construct(public readonly float $total = 10.0) {}

        public float $withTax {
            get => $this->total * 1.5;
        }
    };

    expect(faultsOfTheShapeOf($withASet::class))->toBe(['$name has a set'])
        ->and(faultsOfTheShapeOf($notReadonly::class))->toBe(['$name is not readonly, and is not a computed property with a get'])
        ->and(faultsOfTheShapeOf($untyped::class))->toBe(['$label is a computed property with no declared type'])
        ->and(faultsOfTheShapeOf($computed::class))->toBe([]);
});
