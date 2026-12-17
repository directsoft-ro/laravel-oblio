[🇬🇧 English](../en/einvoice.md) | 🇷🇴 Română

# e-Factura (SPV)

> Documentația oficială a API-ului Oblio: [oblio.eu/api](https://www.oblio.eu/api)

**Cuprins**

- [Trimiterea unei facturi în SPV: `POST /docs/einvoice`](#trimiterea-unei-facturi-în-spv-post-docseinvoice)
- [Descărcarea arhivei SPV: `GET /docs/einvoice`](#descărcarea-arhivei-spv-get-docseinvoice)

## Trimiterea unei facturi în SPV: `POST /docs/einvoice`

```php
use Oblio\Oblio\Enums\EinvoiceStatus;
use Oblio\Oblio\Facades\Oblio;

$status = Oblio::sendEinvoice('FCT', '0051');   // EinvoiceStatusData

$status->status();       // enum EinvoiceStatus
$status->text;           // mesajul de la Oblio
$status->sent;           // bool
$status->code;           // codul brut (int)
$status->isSent();
$status->isProcessing();
$status->hasErrors();
```

| `EinvoiceStatus` | Cod | Semnificație |
|---|---|---|
| `NotSent` | -1 | Netrimisă în SPV |
| `Processing` | 0 | Ajunsă în SPV, în procesare |
| `Sent` | 1 | Trimisă cu succes |
| `HasErrors` | 2 | e-Factura are erori și nu a fost trimisă |

Pentru trimitere automată la crearea facturii, activează „Trimite automat e-Factura in SPV” în Oblio (Setari > Preferinte) și transmite `spvExtern: true` la `new Invoice(...)`.

Exemplu: verificarea periodică a statusului dintr-un job.

```php
match (Oblio::sendEinvoice($series, $number)->status()) {
    EinvoiceStatus::Processing => $this->release(300),
    EinvoiceStatus::HasErrors => $invoice->markSpvFailed(),
    default => $invoice->markSpvSent(),
};
```

Statusul mai multor facturi deodată este disponibil prin `listInvoices(new InvoiceListFilter(withEinvoiceStatus: true))`. Fiecare `InvoiceData` are atunci `einvoiceStatus` (`EinvoiceStatusData`) și `einvoiceLink`. Codurile necunoscute devin `EinvoiceStatus::NotSent`.

## Descărcarea arhivei SPV: `GET /docs/einvoice`

Returnează conținutul brut al fișierului (ZIP cu XML-ul și semnătura ANAF). Un răspuns de eroare aruncă `OblioException`.

```php
use Illuminate\Support\Facades\Storage;

Storage::put("einvoices/FCT-0051.zip", Oblio::downloadEinvoice('FCT', '0051'));

// sau trimite-o direct utilizatorului
return response(Oblio::downloadEinvoice('FCT', '0051'), 200, [
    'Content-Type' => 'application/zip',
    'Content-Disposition' => 'attachment; filename="FCT-0051.zip"',
]);
```
