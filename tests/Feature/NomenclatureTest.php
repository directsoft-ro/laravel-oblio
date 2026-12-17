<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Data\Responses\ClientData;
use Oblio\Oblio\Data\Responses\CompanyData;
use Oblio\Oblio\Data\Responses\LanguageData;
use Oblio\Oblio\Data\Responses\ManagementData;
use Oblio\Oblio\Data\Responses\ProductData;
use Oblio\Oblio\Data\Responses\SeriesData;
use Oblio\Oblio\Data\Responses\VatRateData;
use Oblio\Oblio\Exceptions\OblioCifMissingException;
use Oblio\Oblio\Facades\Oblio;

beforeEach(function () {
    config(['oblio.cif' => 'RO123']);
    $this->withCachedToken();
});

it('lists companies', function () {
    Http::fake(['*' => Http::response(['status' => 200, 'statusMessage' => 'Success', 'data' => [
        ['cif' => 'RO123', 'company' => 'Firma SRL', 'userTypeAccess' => 'admin'],
    ]])]);

    $companies = Oblio::companies();

    expect($companies)->toHaveCount(1)
        ->and($companies->first())->toBeInstanceOf(CompanyData::class)
        ->and($companies->first()?->company)->toBe('Firma SRL');

    Http::assertSent(
        fn (Request $request): bool => $request->url() === 'https://www.oblio.eu/api/nomenclature/companies'
            && $request->hasHeader('Authorization', 'Bearer token'),
    );
});

it('calls each nomenclature endpoint with the default cif', function (string $method, string $path, string $class) {
    Http::fake(['*' => Http::response(['status' => 200, 'statusMessage' => 'Success', 'data' => [['name' => 'x']]])]);

    $items = Oblio::{$method}();

    expect($items)->toHaveCount(1)->and($items->first())->toBeInstanceOf($class);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === "https://www.oblio.eu/api/nomenclature/{$path}?cif=RO123");
})->with([
    ['vatRates', 'vat_rates', VatRateData::class],
    ['clients', 'clients', ClientData::class],
    ['products', 'products', ProductData::class],
    ['series', 'series', SeriesData::class],
    ['languages', 'languages', LanguageData::class],
    ['management', 'management', ManagementData::class],
]);

it('passes filters and an explicit cif', function () {
    Http::fake(['*' => Http::response(['status' => 200, 'statusMessage' => 'Success', 'data' => []])]);

    Oblio::products(['name' => 'Cafea', 'offset' => 250], 'RO999');

    Http::assertSent(fn (Request $request): bool => $request['cif'] === 'RO999'
        && $request['name'] === 'Cafea'
        && str_contains($request->url(), 'offset=250'));
});

it('requires a cif', function () {
    config(['oblio.cif' => null]);

    Oblio::series();
})->throws(OblioCifMissingException::class, 'CIF is missing');

it('can be caught as an unexpected value exception', function () {
    config(['oblio.cif' => null]);

    Oblio::series();
})->throws(UnexpectedValueException::class, 'CIF is missing');
