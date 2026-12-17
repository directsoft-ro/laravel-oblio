<?php

declare(strict_types=1);

namespace Oblio\Oblio\Enums;

/**
 * How a tax receipt (bon fiscal) was paid.
 */
enum OperationType: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Voucher = 'voucher';
    case Modern = 'modern';
}
