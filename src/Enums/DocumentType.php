<?php

declare(strict_types=1);

namespace Oblio\Oblio\Enums;

use LogicException;

enum DocumentType: string
{
    case Invoice = 'invoice';
    case Proforma = 'proforma';
    case Notice = 'notice';
    case TaxReceipt = 'tax_receipt';

    /**
     * The value Oblio expects in referenceDocument.type for this document.
     *
     * @throws LogicException for a tax receipt, which cannot be a reference document
     */
    public function referenceType(): ReferenceDocumentType
    {
        return match ($this) {
            self::Invoice => ReferenceDocumentType::Invoice,
            self::Proforma => ReferenceDocumentType::Proforma,
            self::Notice => ReferenceDocumentType::Notice,
            self::TaxReceipt => throw new LogicException('A tax receipt cannot be used as a reference document.'),
        };
    }
}
