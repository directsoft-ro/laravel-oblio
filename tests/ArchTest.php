<?php

declare(strict_types=1);

arch()->preset()->php();

arch()->preset()->security();

arch('it will not use dd(), ddd(), env(), or exit()')
    ->expect(['dd', 'ddd', 'env', 'exit'])
    ->each->not->toBeUsed();

arch('the package source declares strict types')
    ->expect('Oblio\Oblio')
    ->toUseStrictTypes();

arch('request DTOs, data and enums do not depend on drivers, transports or HTTP')
    ->expect(['Oblio\Oblio\Data', 'Oblio\Oblio\Enums'])
    ->not->toUse([
        'Oblio\Oblio\Drivers',
        'Oblio\Oblio\Transport',
        'Illuminate\Http',
        'Illuminate\Support\Facades\Http',
    ]);

arch('only transports talk to the HTTP client')
    ->expect(['Illuminate\Support\Facades\Http', 'Illuminate\Http\Client\Factory'])
    ->toOnlyBeUsedIn('Oblio\Oblio\Transport');

arch('commands depend on the contract, not on the concrete Oblio class')
    ->expect('Oblio\Oblio\Console')
    ->toUse('Oblio\Oblio\OblioInterface')
    ->not->toUse('Oblio\Oblio\Oblio');

arch('drivers delegate to a transport instead of extending each other')
    ->expect(['Oblio\Oblio\Drivers', 'Oblio\Oblio\Testing\OblioFake'])
    ->not->toUse('Illuminate\Support\Facades\Http');

arch('testing helpers are only used by the facade')
    ->expect('Oblio\Oblio\Testing')
    ->toOnlyBeUsedIn(['Oblio\Oblio\Testing', 'Oblio\Oblio\Facades']);

arch('package exceptions implement OblioThrowable')
    ->expect('Oblio\Oblio\Exceptions')
    ->classes()
    ->toImplement('Oblio\Oblio\Exceptions\OblioThrowable');

arch('the Oblio class implements the injectable contract')
    ->expect('Oblio\Oblio\Oblio')
    ->toImplement('Oblio\Oblio\OblioInterface');

arch('the API methods are declared once, in OblioApiInterface')
    ->expect(['Oblio\Oblio\OblioInterface', 'Oblio\Oblio\Drivers\OblioDriverInterface'])
    ->toExtend('Oblio\Oblio\OblioApiInterface');

arch('enums are enums')
    ->expect('Oblio\Oblio\Enums')
    ->toBeEnums();

arch('transports implement the transport contract')
    ->expect('Oblio\Oblio\Transport')
    ->classes()
    ->toImplement('Oblio\Oblio\Transport\Transport');

arch('response DTOs extend ResponseData')
    ->expect('Oblio\Oblio\Data\Responses')
    ->classes()
    ->toExtend('Oblio\Oblio\Data\Responses\ResponseData')
    ->ignoring(['Oblio\Oblio\Data\Responses\ResponseData', 'Oblio\Oblio\Data\Responses\Value']);

arch('token handling does not depend on drivers or transports')
    ->expect('Oblio\Oblio\Auth')
    ->not->toUse(['Oblio\Oblio\Drivers', 'Oblio\Oblio\Transport', 'Illuminate\Support\Facades\Http']);

arch('token handling only uses the AccessToken DTO from the package')
    ->expect('Oblio\Oblio\Auth')
    ->not->toUse([
        'Oblio\Oblio\Oblio',
        'Oblio\Oblio\OblioManager',
        'Oblio\Oblio\Facades',
        'Oblio\Oblio\Testing',
        'Oblio\Oblio\Console',
        'Oblio\Oblio\Data\Requests',
        'Oblio\Oblio\Exceptions',
        'Oblio\Oblio\Enums',
    ]);
