<?php

declare(strict_types=1);

namespace Oblio\Oblio\Enums;

enum EinvoiceStatus: int
{
    case NotSent = -1;
    case Processing = 0;
    case Sent = 1;
    case HasErrors = 2;
}
