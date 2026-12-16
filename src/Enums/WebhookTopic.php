<?php

declare(strict_types=1);

namespace Oblio\Oblio\Enums;

enum WebhookTopic: string
{
    case Stock = 'stock';
    case InvoiceSaveDraft = 'Invoice/SaveDraft';
    case ProformaSaveDraft = 'Proforma/SaveDraft';
    case NoticeSaveDraft = 'Notice/SaveDraft';
    case TaxReceiptSaveDraft = 'TaxReceipt/SaveDraft';
    case InvoiceUpdate = 'Invoice/Update';
    case ProformaUpdate = 'Proforma/Update';
    case NoticeUpdate = 'Notice/Update';
    case InvoiceCancel = 'Invoice/Cancel';
    case ProformaCancel = 'Proforma/Cancel';
    case NoticeCancel = 'Notice/Cancel';
    case TaxReceiptCancel = 'TaxReceipt/Cancel';
    case CollectInserted = 'Collect/Inserted';
}
