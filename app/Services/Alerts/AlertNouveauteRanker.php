<?php

namespace App\Services\Alerts;

use App\Models\Alert;
use App\Models\CompanySettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Phase 2 §6 — the shared "is this alert flagged as new today" ranking used
 * by App\Http\Controllers\AlertController (the journal's "nouveau" badge)
 * and available to any other future consumer of the same concept (a
 * "compteur partagé" per the brief — one ranking, computed once, rather than
 * a separate ad hoc count wherever it's needed).
 *
 * The daily cap NEVER hides an alert or blocks its creation — every alert
 * that cleared AlertEngine's materiality gate is fully created and
 * consultable in the journal regardless of rank. This only decides which of
 * TODAY's newly-created alerts (by `premiere_detection_le`, which
 * AlertEngine never touches on reopen — see its own docblock) are flagged
 * "nouveau", ranked by `montant_en_jeu_dh` (the same uniform materiality
 * figure AlertEngine persists) so the most financially significant new
 * situations are the ones surfaced as "new", not simply the most recent.
 */
final class AlertNouveauteRanker
{
    /**
     * @param  Collection<int, Alert>  $alertes
     * @return array<int, bool> alert id => flagged "nouveau"
     */
    public function marquer(int $companyId, Collection $alertes): array
    {
        $plafond = (int) CompanySettings::forCompany($companyId)->plafond_nouvelles_alertes_jour;
        $aujourdhui = CarbonImmutable::now()->toDateString();

        $creeesAujourdhui = $alertes
            ->filter(fn (Alert $a): bool => $a->premiere_detection_le !== null && $a->premiere_detection_le->toDateString() === $aujourdhui)
            ->sortByDesc(fn (Alert $a): float => (float) ($a->montant_en_jeu_dh ?? 0.0))
            ->values();

        $retenues = $creeesAujourdhui->take($plafond)->pluck('id')->all();

        $resultat = [];
        foreach ($alertes as $alerte) {
            $resultat[$alerte->id] = in_array($alerte->id, $retenues, true);
        }

        return $resultat;
    }
}
