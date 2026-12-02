<?php

declare(strict_types=1);

/*
 * Prints the public surface of Trama as JSON: every class under src/ that is
 * not marked @internal, with its properties and its methods, public and
 * protected, as they are declared and as their docblocks describe them.
 *
 * The documentation builds its Reference section from this output. A method
 * without a sentence of its own is an error: it is listed and nothing is printed.
 *
 *   php bin/reference.php
 */

require __DIR__.'/../vendor/autoload.php';

$source = realpath(__DIR__.'/../src');
$classes = [];
$silent = [];

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator((string) $source, FilesystemIterator::SKIP_DOTS));

foreach ($files as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $name = 'Trama\\'.str_replace('/', '\\', substr($file->getPathname(), strlen((string) $source) + 1, -4));
    $class = new ReflectionClass($name);
    $doc = docblock($class->getDocComment());

    if (isset($doc['tags']['internal'])) {
        continue;
    }

    if ($doc['text'] === '') {
        $silent[] = $name;
    }

    $constructorDoc = docblock($class->getConstructor()?->getDocComment() ?: false);

    $properties = [];

    foreach ($class->getProperties(ReflectionProperty::IS_PUBLIC | ReflectionProperty::IS_PROTECTED) as $property) {
        if ($property->getDeclaringClass()->getName() !== $name || $class->isEnum()) {
            continue;
        }

        $own = docblock($property->getDocComment());

        $properties[] = [
            'name' => $property->getName(),
            'visibility' => $property->isPublic() ? 'public' : 'protected',
            'type' => type($property->getType()),
            'docType' => $constructorDoc['params'][$property->getName()]['type'] ?? ($own['tags']['var'][0] ?? null),
            'description' => $constructorDoc['params'][$property->getName()]['description'] ?? $own['text'],
        ];
    }

    $methods = [];

    foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_PROTECTED) as $method) {
        if ($method->getDeclaringClass()->getName() !== $name || ($class->isEnum() && in_array($method->getName(), ['cases', 'from', 'tryFrom'], true))) {
            continue;
        }

        $own = docblock($method->getDocComment());
        $isConstructor = $method->getName() === '__construct';

        if ($isConstructor && $method->getNumberOfParameters() === 0) {
            continue;
        }

        if ($own['text'] === '' && ! $isConstructor) {
            // A method that only fulfils what its parent or its interface asked for is described there.
            if (! inherited($method)) {
                $silent[] = "{$name}::{$method->getName()}()";
            }
        }

        $parameters = [];

        foreach ($method->getParameters() as $parameter) {
            $parameters[] = [
                'name' => $parameter->getName(),
                'type' => type($parameter->getType()),
                'docType' => $own['params'][$parameter->getName()]['type'] ?? null,
                'description' => $own['params'][$parameter->getName()]['description'] ?? '',
                'default' => $parameter->isDefaultValueAvailable() ? value($parameter) : null,
                'variadic' => $parameter->isVariadic(),
            ];
        }

        $methods[] = [
            'name' => $method->getName(),
            'visibility' => $method->isPublic() ? 'public' : 'protected',
            'static' => $method->isStatic(),
            'abstract' => $method->isAbstract() && ! $class->isInterface(),
            'final' => $method->isFinal(),
            'signature' => signature($method, $parameters),
            'description' => $own['text'],
            'parameters' => $parameters,
            'returnType' => type($method->getReturnType()),
            'returnDocType' => $own['tags']['return'][0] ?? null,
            'fulfils' => inherited($method),
        ];
    }

    $classes[] = [
        'name' => $name,
        'shortName' => $class->getShortName(),
        'namespace' => $class->getNamespaceName(),
        'kind' => match (true) {
            $class->isInterface() => 'interface',
            $class->isEnum() => 'enum',
            $class->isAbstract() => 'abstract class',
            $class->isFinal() => 'final class',
            default => 'class',
        },
        'readonly' => $class->isReadOnly(),
        'description' => $doc['text'],
        'templates' => array_merge($doc['tags']['template'] ?? [], $doc['tags']['template-covariant'] ?? []),
        'extends' => $class->getParentClass() ? $class->getParentClass()->getName() : null,
        'implements' => array_values(array_filter($class->getInterfaceNames(), static fn (string $interface): bool => str_starts_with($interface, 'Trama\\'))),
        'cases' => $class->isEnum() ? array_map(static fn (ReflectionClassConstant $case): string => $case->getName(), array_values(array_filter($class->getReflectionConstants(), static fn (ReflectionClassConstant $constant): bool => $constant->isEnumCase()))) : [],
        'file' => 'packages/trama/src/'.substr($file->getPathname(), strlen((string) $source) + 1),
        'properties' => $properties,
        'methods' => $methods,
    ];
}

if ($silent !== []) {
    fwrite(STDERR, "These are public and have no sentence that says what they are. Write one in the docblock of each, or mark the class @internal:\n  ".implode("\n  ", $silent)."\n");

    exit(1);
}

usort($classes, static fn (array $a, array $b): int => $a['name'] <=> $b['name']);

echo json_encode(['classes' => $classes], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), "\n";

/**
 * The text of a docblock apart from its tags.
 *
 * @return array{text: string, params: array<string, array{type: string, description: string}>, tags: array<string, list<string>>}
 */
function docblock(string|false $comment): array
{
    $lines = $comment === false ? [] : array_map(
        static fn (string $line): string => (string) preg_replace('#^\s*(/\*\*|\*/|\*)\s?#', '', rtrim((string) preg_replace('#\*/\s*$#', '', $line))),
        explode("\n", $comment),
    );

    $text = [];
    $params = [];
    $tags = [];
    $inTags = false;
    $last = null;

    foreach ($lines as $line) {
        if (preg_match('/^@param\s+(\S.*?)\s+\$(\w+)\s*(.*)$/', $line, $match) === 1) {
            $inTags = true;
            $params[$match[2]] = ['type' => trim($match[1]), 'description' => trim($match[3])];
            $last = $match[2];
        } elseif (preg_match('/^@([\w-]+)\s*(.*)$/', $line, $match) === 1) {
            $inTags = true;
            $tags[$match[1]][] = trim($match[2]);
            $last = null;
        } elseif ($inTags) {
            if ($last !== null && trim($line) !== '') {
                $params[$last]['description'] = trim($params[$last]['description'].' '.trim($line));
            }
        } else {
            $text[] = $line;
        }
    }

    return ['text' => trim(implode("\n", $text)), 'params' => $params, 'tags' => $tags];
}

/** Whether a method fulfils one that a parent or an interface of Trama declares. */
function inherited(ReflectionMethod $method): ?string
{
    $class = $method->getDeclaringClass();
    $candidates = $class->getInterfaces();

    for ($parent = $class->getParentClass(); $parent !== false; $parent = $parent->getParentClass()) {
        $candidates[] = $parent;
    }

    foreach ($candidates as $candidate) {
        if (str_starts_with($candidate->getName(), 'Trama\\') && $candidate->hasMethod($method->getName())) {
            return $candidate->getMethod($method->getName())->getDeclaringClass()->getName();
        }
    }

    return null;
}

function type(?ReflectionType $type): ?string
{
    return $type === null ? null : (string) preg_replace('/(?<![\w\\\\])\\\\?(?:[A-Za-z_]\w*\\\\)+(\w+)/', '$1', (string) $type);
}

function value(ReflectionParameter $parameter): string
{
    if ($parameter->isDefaultValueConstant()) {
        return (string) preg_replace('/^.*\\\\/', '', (string) $parameter->getDefaultValueConstantName());
    }

    $value = $parameter->getDefaultValue();

    return match (true) {
        $value === null => 'null',
        $value === [] => '[]',
        is_object($value) => $value instanceof UnitEnum ? (new ReflectionClass($value))->getShortName().'::'.$value->name : 'new '.(new ReflectionClass($value))->getShortName(),
        default => var_export($value, true),
    };
}

/**
 * @param  list<array{name: string, type: ?string, default: ?string, variadic: bool}>  $parameters
 */
function signature(ReflectionMethod $method, array $parameters): string
{
    $written = array_map(
        static fn (array $parameter): string => trim(($parameter['type'] ?? '').' '.($parameter['variadic'] ? '...' : '').'$'.$parameter['name'].($parameter['default'] === null ? '' : ' = '.$parameter['default'])),
        $parameters,
    );

    $list = implode(', ', $written);

    if (strlen($list) > 70) {
        $list = "\n    ".implode(",\n    ", $written).",\n";
    }

    return implode(' ', array_filter([
        $method->isAbstract() && ! $method->getDeclaringClass()->isInterface() ? 'abstract' : '',
        $method->isFinal() ? 'final' : '',
        $method->isPublic() ? 'public' : 'protected',
        $method->isStatic() ? 'static' : '',
        'function',
    ])).' '.$method->getName().'('.$list.')'.($method->hasReturnType() ? ': '.type($method->getReturnType()) : '');
}
