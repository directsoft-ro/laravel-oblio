<div align="center">
    <h1>Laravel Oblio</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/directsoft/laravel-oblio"><img src="https://img.shields.io/packagist/v/directsoft/laravel-oblio.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/directsoft/laravel-oblio"><img src="https://img.shields.io/packagist/php-v/directsoft/laravel-oblio.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/directsoft/laravel-oblio"><img src="https://badge.laravel.cloud/badge/directsoft/laravel-oblio?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/directsoft-ro/laravel-oblio/actions"><img alt="GitHub Workflow Status (master)" src="https://img.shields.io/github/actions/workflow/status/directsoft-ro/laravel-oblio/tests.yml?branch=master&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/directsoft/laravel-oblio"><img src="https://img.shields.io/packagist/dt/directsoft/laravel-oblio.svg?style=flat-square" alt="Total Downloads"></a>
</p>

English | [Română](README.ro.md)

Oblio.eu API implementation for Laravel

## Installation

You can install the package via Composer:

```bash
composer require directsoft/laravel-oblio
```

You may publish all of the package's resources at once:

```bash
php artisan vendor:publish --tag="oblio"
```

Or, you may publish each resource individually:

### Publishing the Configuration File

```bash
php artisan vendor:publish --tag="oblio-config"
```

## Quick start

```dotenv
OBLIO_CLIENT_ID=you@example.com
OBLIO_CLIENT_SECRET=...
OBLIO_CIF=RO12345678
```

```php
use Oblio\Oblio\Data\Requests\{Client, Invoice, Product};
use Oblio\Oblio\Facades\Oblio;

// Tokens are requested, cached and renewed automatically from OBLIO_CLIENT_ID / OBLIO_CLIENT_SECRET.

$invoice = Oblio::createInvoice(new Invoice(
    cif: config('oblio.cif'),
    seriesName: 'FCT',
    client: new Client(name: 'Client SRL', cif: 'RO37311090'),
    products: [new Product(name: 'Consultanta', price: 500, vatName: 'Normala', vatPercentage: 19)],
    idempotencyKey: 'order-1001',
));

$invoice->link; // PDF
```

Prefer dependency injection? Type-hint `Oblio\Oblio\OblioInterface`. It resolves to the same instance as the facade and has the same methods:

```php
use Oblio\Oblio\OblioInterface;

public function __construct(private OblioInterface $oblio) {}

$this->oblio->createInvoice($invoice);
```

## Documentation

**Official Oblio API:** [oblio.eu/api](https://www.oblio.eu/api)

**English:** [developer guide](docs/en/README.md)

- [Installation and configuration](docs/en/installation.md)
- [Authentication](docs/en/authentication.md)
- [Nomenclatures](docs/en/nomenclatures.md)
- [Documents](docs/en/documents.md)
- [e-Factura (SPV)](docs/en/einvoice.md)
- [Webhooks](docs/en/webhooks.md)
- [Errors and testing](docs/en/errors-and-testing.md)

**Română:** [ghid pentru dezvoltatori](docs/ro/README.md)

- [Instalare și configurare](docs/ro/installation.md)
- [Autentificare](docs/ro/authentication.md)
- [Nomenclatoare](docs/ro/nomenclatures.md)
- [Documente](docs/ro/documents.md)
- [e-Factura (SPV)](docs/ro/einvoice.md)
- [Webhooks](docs/ro/webhooks.md)
- [Erori și testare](docs/ro/errors-and-testing.md)

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Laravel Oblio! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Ivan Stoianov](https://github.com/directsoft)
- [All Contributors](../../contributors)

## License

Laravel Oblio is open-sourced software licensed under the [MIT license](LICENSE.md).
