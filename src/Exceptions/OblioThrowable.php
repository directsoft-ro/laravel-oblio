<?php

declare(strict_types=1);

namespace Oblio\Oblio\Exceptions;

use Throwable;

/**
 * Implemented by every exception the package defines, so applications can
 * catch them all with a single catch (OblioThrowable $e).
 */
interface OblioThrowable extends Throwable
{
    //
}
