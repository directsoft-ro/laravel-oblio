<?php

declare(strict_types=1);

namespace Oblio\Oblio\Enums;

enum CollectType: string
{
    case Receipt = 'Chitanta';
    case FiscalReceipt = 'Bon fiscal';
    case FiscalReceiptCard = 'Bon fiscal card';
    case OtherCash = 'Alta incasare numerar';
    case PaymentOrder = 'Ordin de plata';
    case PostalOrder = 'Mandat postal';
    case Card = 'Card';
    case Cheque = 'CEC';
    case PromissoryNote = 'Bilet ordin';
    case OtherBank = 'Alta incasare banca';
    case CashOnDelivery = 'Ramburs';
}
