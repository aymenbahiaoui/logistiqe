<?php

namespace App\Services\Achats\Exceptions;

/**
 * Thrown by App\Services\Achats\PurchaseOrderLifecycleService and
 * App\Services\Achats\PurchaseOrderReceptionService when the requested
 * action doesn't apply to the purchase order's current status. Callers
 * (App\Http\Controllers\AchatController) catch this and turn it into a
 * French flash error via `back()->with('error', ...)`, per CLAUDE.md's
 * mutation convention — never a raw 500.
 */
final class TransitionInvalidePurchaseOrderException extends \RuntimeException {}
