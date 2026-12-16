<?php

declare(strict_types=1);

namespace Oblio\Oblio\Enums;

enum DocumentType: string
{
    case Invoice = 'invoice';
    case Proforma = 'proforma';
    case Notice = 'notice';

    /**
     * The value Oblio expects in referenceDocument.type for this document.
     */
    public function referenceType(): ReferenceDocumentType
    {
        return match ($this) {
            self::Invoice => ReferenceDocumentType::Invoice,
            self::Proforma => ReferenceDocumentType::Proforma,
            self::Notice => ReferenceDocumentType::Notice,
        };
    }
}
