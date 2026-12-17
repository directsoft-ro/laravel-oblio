🇬🇧 English | [🇷🇴 Română](../ro/einvoice.md)

# e-Factura (SPV)

> Official Oblio API reference: [oblio.eu/api](https://www.oblio.eu/api)

**Contents**

- [Send an invoice to SPV: `POST /docs/einvoice`](#send-an-invoice-to-spv-post-docseinvoice)
- [Download the SPV archive: `GET /docs/einvoice`](#download-the-spv-archive-get-docseinvoice)

## Send an invoice to SPV: `POST /docs/einvoice`

```php
use Oblio\Oblio\Enums\EinvoiceStatus;
use Oblio\Oblio\Facades\Oblio;

$status = Oblio::sendEinvoice('FCT', '0051');   // EinvoiceStatusData

$status->status();       // EinvoiceStatus enum
$status->text;           // message from Oblio
$status->sent;           // bool
$status->code;           // raw code (int)
$status->isSent();
$status->isProcessing();
$status->hasErrors();
```

| `EinvoiceStatus` | Code | Meaning |
|---|---|---|
| `NotSent` | -1 | Not sent to SPV |
| `Processing` | 0 | Arrived in SPV, being processed |
| `Sent` | 1 | Sent successfully |
| `HasErrors` | 2 | The e-Factura has errors and was not sent |

To send automatically when the invoice is created, enable "Trimite automat e-Factura in SPV" in Oblio (Setari > Preferinte) and pass `spvExtern: true` to `new Invoice(...)`.

Example: poll the status from a job.

```php
match (Oblio::sendEinvoice($series, $number)->status()) {
    EinvoiceStatus::Processing => $this->release(300),
    EinvoiceStatus::HasErrors => $invoice->markSpvFailed(),
    default => $invoice->markSpvSent(),
};
```

The status of many invoices at once is available through `listInvoices(new InvoiceListFilter(withEinvoiceStatus: true))`. Each `InvoiceData` then has `einvoiceStatus` (`EinvoiceStatusData`) and `einvoiceLink`. Unknown codes map to `EinvoiceStatus::NotSent`.

## Download the SPV archive: `GET /docs/einvoice`

Returns the raw file contents (ZIP with the XML and the ANAF signature). An error answer throws `OblioException`.

```php
use Illuminate\Support\Facades\Storage;

Storage::put("einvoices/FCT-0051.zip", Oblio::downloadEinvoice('FCT', '0051'));

// or stream it to the user
return response(Oblio::downloadEinvoice('FCT', '0051'), 200, [
    'Content-Type' => 'application/zip',
    'Content-Disposition' => 'attachment; filename="FCT-0051.zip"',
]);
```
