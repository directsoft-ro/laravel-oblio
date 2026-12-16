<?php

declare(strict_types=1);

use Oblio\Oblio\Drivers\OblioDriverInterface;
use Oblio\Oblio\Facades\Oblio as OblioFacade;
use Oblio\Oblio\Oblio;

/**
 * @return array<string, string> method => "@method" line
 */
function facadeMethods(): array
{
    preg_match_all('/@method\s+static\s+.+?\s(\w+)\(/', (string) (new ReflectionClass(OblioFacade::class))->getDocComment(), $matches);

    return array_combine($matches[1], $matches[0]);
}

it('documents every driver method on the facade', function () {
    $driverMethods = array_map(
        fn (ReflectionMethod $method): string => $method->getName(),
        (new ReflectionClass(OblioDriverInterface::class))->getMethods(),
    );

    expect(array_diff($driverMethods, array_keys(facadeMethods())))->toBe([]);
});

it('documents only methods that exist', function () {
    $available = [
        ...array_map(fn (ReflectionMethod $m): string => $m->getName(), (new ReflectionClass(OblioDriverInterface::class))->getMethods()),
        ...array_map(fn (ReflectionMethod $m): string => $m->getName(), (new ReflectionClass(Oblio::class))->getMethods(ReflectionMethod::IS_PUBLIC)),
    ];

    expect(array_diff(array_keys(facadeMethods()), $available))->toBe([]);
});

it('documents the same return type as the interface', function () {
    $lines = facadeMethods();

    foreach ((new ReflectionClass(OblioDriverInterface::class))->getMethods() as $method) {
        $type = ltrim((string) $method->getReturnType(), '?');
        $short = $type === 'static' ? 'OblioDriverInterface' : class_basename($type);

        expect($lines[$method->getName()])->toContain($short);
    }
});
