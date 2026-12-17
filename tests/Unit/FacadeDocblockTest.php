<?php

declare(strict_types=1);

use Oblio\Oblio\Drivers\OblioDriverInterface;
use Oblio\Oblio\Facades\Oblio as OblioFacade;
use Oblio\Oblio\OblioInterface;

/**
 * @return array<string, string> method => "@method" line
 */
function facadeMethods(): array
{
    $docblock = (string) (new ReflectionClass(OblioFacade::class))->getDocComment();

    preg_match_all('/@method\s+static\s+.+?\s(\w+)\(/', $docblock, $matches);

    return array_combine($matches[1], $matches[0]);
}

/**
 * @param  class-string  $class
 * @return list<string>
 */
function methodNames(string $class): array
{
    return array_map(
        fn (ReflectionMethod $method): string => $method->getName(),
        (new ReflectionClass($class))->getMethods(),
    );
}

it('declares every driver method on the contract', function () {
    $missing = array_diff(methodNames(OblioDriverInterface::class), methodNames(OblioInterface::class));

    expect(array_values($missing))->toBe([]);
});

it('documents every contract method on the facade', function () {
    expect(array_values(array_diff(methodNames(OblioInterface::class), array_keys(facadeMethods()))))->toBe([]);
});

it('documents only contract methods on the facade', function () {
    expect(array_values(array_diff(array_keys(facadeMethods()), methodNames(OblioInterface::class))))->toBe([]);
});

it('documents the same return type as the contract', function () {
    $lines = facadeMethods();

    foreach ((new ReflectionClass(OblioInterface::class))->getMethods() as $method) {
        $type = ltrim((string) $method->getReturnType(), '?');

        expect($lines[$method->getName()])->toContain(class_basename($type));
    }
});
