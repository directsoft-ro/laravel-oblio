<?php

declare(strict_types=1);

namespace Oblio\Oblio\Enums;

enum ReferenceDocumentType: string
{
    case Invoice = 'Factura';
    case Proforma = 'Proforma';
    case Notice = 'Aviz';
}
