<?php

namespace App\Support;

/**
 * Single source of truth for formatting a monetary amount as dirhams (DH) —
 * this product is explicitly Moroccan (see DemoMoroccanSeeder), so every
 * amount shown to a user must read in DH, never in euros. Before this class
 * existed, `number_format(...).' €'` was duplicated ad hoc across several
 * controllers (StockClassificationController, DlcController, AchatController,
 * NarrativeComposer, ExecutiveSummaryPresenter) — all now route through here.
 */
final class Money
{
    /**
     * Formats a whole-dirham amount: "12 500 DH" (space-separated thousands,
     * no decimals — the convention already established by this codebase's
     * existing amount displays, e.g. AchatController's montant column).
     */
    public static function dh(float $montant): string
    {
        return number_format($montant, 0, ',', ' ').' DH';
    }

    /**
     * Formats a large amount in millions when it clears the threshold —
     * "1,20 M DH" — matching the abbreviation convention already used for
     * DLC/stock valuations (StockClassificationController::valeurLibelle(),
     * DlcController's equivalent) before this class existed.
     */
    public static function dhAbrege(float $montant): string
    {
        if (abs($montant) >= 1_000_000) {
            return number_format($montant / 1_000_000, 2, ',', ' ').' M DH';
        }

        return self::dh($montant);
    }
}
