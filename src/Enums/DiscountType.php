<?php

declare(strict_types=1);

namespace Oblio\Oblio\Enums;

enum DiscountType: string
{
    case Percentage = 'procentual';
    case Value = 'valoric';
}
