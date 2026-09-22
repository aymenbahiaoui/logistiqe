<?php

namespace App\Services\Transport\Exceptions;

use RuntimeException;

/**
 * Thrown by App\Services\Transport\DeliveryLineTracker when a caller tries
 * to mark a `DeliveryLine` as "non livrée" or "reportée" without supplying a
 * `motif` — see App\Enums\DeliveryLineStatus::motifRequis().
 */
class MotifRequisException extends RuntimeException
{
}
