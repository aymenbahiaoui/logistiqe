<?php

namespace App\Services\Executive\Results;

/**
 * "Pertes DLC évitées" over the period — see
 * ExecutiveSummaryService::pertesDlcEvitees() for the full computation.
 *
 * `montant` is now REAL, sourced from `dlc_loss_history`
 * (App\Models\DlcLossHistoryEntry), which App\Console\Commands\
 * RecalculateDlcCommand and App\Jobs\DetectDlcLosses populate nightly — it
 * is no longer the hardcoded 0.0 placeholder from the earlier "Agent
 * Exécutif" feature (see this class's git history / the mission that closed
 * this gap). It is computed as
 * `valeur_a_risque_detectee - valeur_reellement_perdue` for the calendar
 * month(s) overlapping the requested period: "what our vigilance flagged as
 * at risk, minus what we actually ended up losing anyway" — a genuine
 * avoided-loss figure, floored at 0.0 (see the service for why).
 *
 * `comparaison` gives this KPI the same period-over-period treatment already
 * established for every other Agent Exécutif KPI (see
 * App\Services\Executive\Results\ComparaisonPeriodeResult) — for a company
 * with no `dlc_loss_history` rows at all (e.g. no perishable products), both
 * periods are legitimately 0.0.
 *
 * `nombreAlertesResolues` is still kept for transparency: how many DLC-risk
 * situations were auto-resolved (moved/sold before re-flagging) during the
 * period, per `alert_history` — unchanged from the earlier gap-era version.
 */
final readonly class PertesDlcEviteesResult
{
    public function __construct(
        public float $montant,
        public int $nombreAlertesResolues,
        public ComparaisonPeriodeResult $comparaison,
    ) {}
}
