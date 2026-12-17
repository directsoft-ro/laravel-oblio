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

[English](README.md) | Română

Implementare a API-ului Oblio.eu pentru Laravel

## Instalare

Poți instala pachetul prin Composer:

```bash
composer require directsoft/laravel-oblio
```

Poți publica toate resursele pachetului deodată:

```bash
php artisan vendor:publish --tag="oblio"
```

Sau poți publica fiecare resursă separat:

### Publicarea fișierului de configurare

```bash
php artisan vendor:publish --tag="oblio-config"
```

## Pornire rapidă

```dotenv
OBLIO_CLIENT_ID=you@example.com
OBLIO_CLIENT_SECRET=...
OBLIO_CIF=RO12345678
```

```php
use Oblio\Oblio\Data\Requests\{Client, Invoice, Product};
use Oblio\Oblio\Facades\Oblio;

// Tokenele sunt solicitate, memorate în cache și reînnoite automat pe baza OBLIO_CLIENT_ID / OBLIO_CLIENT_SECRET.

$invoice = Oblio::createInvoice(new Invoice(
    cif: config('oblio.cif'),
    seriesName: 'FCT',
    client: new Client(name: 'Client SRL', cif: 'RO37311090'),
    products: [new Product(name: 'Consultanta', price: 500, vatName: 'Normala', vatPercentage: 19)],
    idempotencyKey: 'order-1001',
));

$invoice->link; // PDF
```

Preferi injectarea dependențelor? Folosește tipul `Oblio\Oblio\OblioInterface`. Este rezolvat la aceeași instanță ca fațada și are aceleași metode:

```php
use Oblio\Oblio\OblioInterface;

public function __construct(private OblioInterface $oblio) {}

$this->oblio->createInvoice($invoice);
```

## Documentație

**API-ul oficial Oblio:** [oblio.eu/api](https://www.oblio.eu/api)

**Română:** [ghid pentru dezvoltatori](docs/ro/README.md)

- [Instalare și configurare](docs/ro/installation.md)
- [Autentificare](docs/ro/authentication.md)
- [Nomenclatoare](docs/ro/nomenclatures.md)
- [Documente](docs/ro/documents.md)
- [e-Factura (SPV)](docs/ro/einvoice.md)
- [Webhooks](docs/ro/webhooks.md)
- [Erori și testare](docs/ro/errors-and-testing.md)

**English:** [developer guide](docs/en/README.md)

- [Installation and configuration](docs/en/installation.md)
- [Authentication](docs/en/authentication.md)
- [Nomenclatures](docs/en/nomenclatures.md)
- [Documents](docs/en/documents.md)
- [e-Factura (SPV)](docs/en/einvoice.md)
- [Webhooks](docs/en/webhooks.md)
- [Errors and testing](docs/en/errors-and-testing.md)

## Jurnal de modificări

Consultă [CHANGELOG](CHANGELOG.md) pentru mai multe informații despre modificările recente.

## Contribuții

Îți mulțumim că iei în considerare contribuția la Laravel Oblio! Te rugăm să citești [ghidul de contribuție](.github/CONTRIBUTING.md) pentru a începe.

## Vulnerabilități de securitate

Te rugăm să consulți [politica noastră de securitate](.github/SECURITY.md) pentru a afla cum poți raporta vulnerabilități de securitate.

## Credite

- [Ivan Stoianov](https://github.com/directsoft)
- [Toți contribuitorii](../../contributors)

## Licență

Laravel Oblio este software open-source licențiat sub [licența MIT](LICENSE.md).
