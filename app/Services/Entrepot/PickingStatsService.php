<?php

namespace App\Services\Entrepot;

use App\Models\Company;
use App\Models\PickingSession;
use App\Services\Entrepot\Results\PickingStatsResult;
use Illuminate\Support\Collection;

/**
 * "KPI entrepôt" — aggregates completed App\Models\PickingSession rows into
 * the averages Agent Entrepôt's warehouse KPI card needs (temps moyen par
 * ligne/unité/commande, productivité par préparateur/zone), plus one derived
 * "signal de réimplantation": the slowest picking zone by average
 * time-per-line, once it has enough sessions to be meaningful.
 *
 * Only sessions with `fin` set count towards any average — an open
 * (in-progress) session has no duration yet. This mirrors
 * App\Services\Logistics\RotationCalculator/SalesVelocityCalculator's own
 * "pure calculator over an assembled window" shape, but this class touches
 * Eloquent directly (same precedent as
 * App\Services\Entrepot\ReimplantationRecommender) since assembling the
 * window IS the whole job here — there is no separate math worth extracting
 * into a pure calculator.
 */
final class PickingStatsService
{
    private const HISTORIQUE_JOURS = 90;

    private const SEUIL_SESSIONS_SIGNIFICATIVES = 3;

    public function resume(Company $company): PickingStatsResult
    {
        $sessions = PickingSession::where('company_id', $company->id)
            ->whereNotNull('fin')
            ->where('debut', '>=', now()->subDays(self::HISTORIQUE_JOURS))
            ->with(['preparateur', 'zonePrincipale'])
            ->get();

        if ($sessions->isEmpty()) {
            return new PickingStatsResult(
                nombreSessions: 0,
                tempsMoyenParLigneSecondes: null,
                tempsMoyenParUniteSecondes: null,
                tempsMoyenParCommandeSecondes: null,
                parPreparateur: [],
                parZone: [],
                zoneLaPlusLenteNom: null,
                zoneLaPlusLenteTempsParLigneSecondes: null,
            );
        }

        $dureeTotale = (int) $sessions->sum(fn (PickingSession $s): int => $s->dureeSecondes() ?? 0);
        $lignesTotales = (int) $sessions->sum('nombre_lignes');
        $unitesTotales = (float) $sessions->sum(fn (PickingSession $s): float => (float) ($s->nombre_unites ?? 0.0));

        $parZone = $this->grouperEtMoyenner($sessions->filter(fn (PickingSession $s): bool => $s->zone_principale_id !== null), 'zone_principale_id', fn (PickingSession $s): string => $s->zonePrincipale?->nom ?? '—');

        $zoneLaPlusLente = collect($parZone)
            ->filter(fn (array $z): bool => $z['nombreSessions'] >= self::SEUIL_SESSIONS_SIGNIFICATIVES && $z['tempsMoyenParLigneSecondes'] !== null)
            ->sortByDesc('tempsMoyenParLigneSecondes')
            ->first();

        return new PickingStatsResult(
            nombreSessions: $sessions->count(),
            tempsMoyenParLigneSecondes: $lignesTotales > 0 ? $dureeTotale / $lignesTotales : null,
            tempsMoyenParUniteSecondes: $unitesTotales > 0.0 ? $dureeTotale / $unitesTotales : null,
            tempsMoyenParCommandeSecondes: $dureeTotale / $sessions->count(),
            parPreparateur: $this->grouperEtMoyenner($sessions, 'preparateur_id', fn (PickingSession $s): string => $s->preparateur?->name ?? 'Non renseigné'),
            parZone: $parZone,
            zoneLaPlusLenteNom: $zoneLaPlusLente['nom'] ?? null,
            zoneLaPlusLenteTempsParLigneSecondes: $zoneLaPlusLente['tempsMoyenParLigneSecondes'] ?? null,
        );
    }

    /**
     * @param  Collection<int, PickingSession>  $sessions
     * @return array<int, array{nom: string, nombreSessions: int, tempsMoyenParLigneSecondes: ?float}>
     */
    private function grouperEtMoyenner(Collection $sessions, string $cleGroupe, \Closure $nomResolver): array
    {
        return $sessions
            ->groupBy($cleGroupe)
            ->map(function (Collection $groupe) use ($nomResolver): array {
                $duree = (int) $groupe->sum(fn (PickingSession $s): int => $s->dureeSecondes() ?? 0);
                $lignes = (int) $groupe->sum('nombre_lignes');

                return [
                    'nom' => $nomResolver($groupe->first()),
                    'nombreSessions' => $groupe->count(),
                    'tempsMoyenParLigneSecondes' => $lignes > 0 ? $duree / $lignes : null,
                ];
            })
            ->sortByDesc('nombreSessions')
            ->values()
            ->all();
    }
}
