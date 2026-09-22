<?php

namespace App\Services\Transport;

use App\Models\DeliveryLine;
use Illuminate\Support\Facades\DB;

/** Handles manual route ordering within one delivery. */
class RouteOrderManager
{
    public function move(DeliveryLine $line, int $direction): void
    {
        DB::transaction(function () use ($line, $direction): void {
            $lines = DeliveryLine::where('delivery_id', $line->delivery_id)
                ->orderBy('ordre')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $index = $lines->search(fn (DeliveryLine $candidate) => $candidate->id === $line->id);
            $neighborIndex = $index + $direction;

            if ($index === false || $neighborIndex < 0 || $neighborIndex >= $lines->count()) {
                return;
            }

            $neighbor = $lines[$neighborIndex];
            $lineOrder = $line->ordre;

            $line->update(['ordre' => $neighbor->ordre]);
            $neighbor->update(['ordre' => $lineOrder]);
        });
    }
}
