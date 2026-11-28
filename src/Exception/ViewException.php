<?php

declare(strict_types=1);

namespace Point\View\Exception;

use RuntimeException;

/**
 * Base class for every exception thrown by Point PHP-View.
 *
 * Catching this type is enough to handle any view-layer failure without
 * swallowing unrelated application errors.
 */
class ViewException extends RuntimeException
{
}
