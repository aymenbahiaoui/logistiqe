<?php

namespace App\Services\Geographie;

use App\Models\CompanySettings;
use App\Models\Delivery;
use App\Models\Sale;
use App\Services\Commercial\CustomerChurnDetector;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Geographie\Results\ZoneAnalysisResult;
use App\Services\Transport\DeliveryPlanner;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Single entry point for business plan §11's geographic analysis — the
 * Eloquent-aware orchestrator that both App\Http\Controllers\
 * AnalyticsController (cached, deferred) and App\Console\Commands\
 * AnalyzeGeographyCommand (nightly, feeds GeographieAlertGenerator) call,
 * exactly mirroring App\Services\Executive\ExecutiveSummaryService::resumer()'s
 * own shape and caching convention.
 *
 * ## Period convention
 *
 * Trailing 90 days vs. the immediately preceding 90-day window, vs. the same
 * 90-day window one year prior when history reaches back that far — no
 * period selector exists on the Analyses page (confirmed against
 * resources/js/Pages/Analyses.jsx before writing this), so this is a fixed
 * default, not a user-configurable window, per the mission's explicit
 * instruction.
 *
 * ## No N+1 queries
 *
 * Every Sale needed (current + previous + year-ago windows, PLUS enough
 * history for CustomerChurnDetector) is fetched in ONE query; zone
 * resolution/normalization and per-zone aggregation then happen in a single
 * PHP pass over that already-fetched collection — the same "one grouped
 * query, then loop in plain PHP" pattern ExecutiveSummaryService's own
 * docblock documents as the acceptable reading of "no N+1" (the constraint
 * is no N+1 *database* queries, not zero PHP iteration). Deliveries are
 * fetched in a second, equally single, eager-loaded query.
 *
 * ## Caching
 *
 * Wrapped in `Cache::remember()`, keyed by company + period + the SAME
 * versioned counter ExecutiveSummaryService uses (ExecutiveSummaryCacheVersion)
 * — reused as-is, not reimplemented, per the mission's explicit instruction
 * that both features invalidate together on the same triggers (import de
 * ventes/clients, etc.).
 */
final class GeographieAnalysisService
{
    private const PERIODE_JOURS = 90;

    private const CACHE_TTL_HEURES = 6;

    /** Sales history fetched for churn detection, beyond the 90-day analysis window itself. */
    private const HISTORIQUE_CHURN_JOURS = 400;

    public function __construct(
        private readonly ZoneNormalizer $normalizer,
        private readonly ZoneAnalyzer $analyzer,
        private readonly CustomerChurnDetector $churnDetector,
        private readonly DeliveryPlanner $deliveryPlanner,
        private readonly ExecutiveSummaryCacheVersion $cacheVersion,
    ) {}

    public function analyser(int $companyId, ?CarbonImmutable $dateReference = null): ZoneAnalysisResult
    {
        $dateReference ??= CarbonImmutable::now()->startOfDay();
        $version = $this->cacheVersion->version($companyId);
        $cle = sprintf('geographie:%d:%s:%d', $companyId, $dateReference->toDateString(), $version);

        return Cache::remember($cle, now()->addHours(self::CACHE_TTL_HEURES), fn () => $this->calculer($companyId, $dateReference));
    }

    private function calculer(int $companyId, CarbonImmutable $dateReference): ZoneAnalysisResult
    {
        [$debut, $fin] = [$dateReference->subDays(self::PERIODE_JOURS - 1), $dateReference];
        $finPrecedent = $debut->subDay();
        $debutPrecedent = $finPrecedent->subDays(self::PERIODE_JOURS - 1);
        $debutAnnee = $debut->copy()->subYear();
        $finAnnee = $fin->copy()->subYear();
        $anneePrecedenteDisponible = $debutAnnee->gte($dateReference->subDays(self::HISTORIQUE_CHURN_JOURS));

        $depuis = $dateReference->copy()->subDays(self::HISTORIQUE_CHURN_JOURS);

        $ventes = Sale::where('company_id', $companyId)
            ->where('date_vente', '>=', $depuis->toDateString())
            ->where('date_vente', '<=', $fin->toDateString())
            ->with('customer:id,nom,zone,ville')
            ->select('id', 'company_id', 'customer_id', 'date_vente', 'montant', 'zone', 'ville')
            ->get();

        // Per-vente resolved zone, computed ONCE per row in this single PHP
        // pass (not a second query per row) — see class docblock.
        $parZone = [];
        /** @var array<int, array{zone: string, dateVente: DateTimeImmutable}> $dernierAchatParClient */
        $dernierAchatParClient = [];
        /** @var array<int, list<array{date: DateTimeImmutable, montant: float}>> $achatsParClient */
        $achatsParClient = [];
        /** @var array<int, string> $nomParClient */
        $nomParClient = [];

        $debutStr = $debut->toDateString();
        $finStr = $fin->toDateString();
        $debutPrecedentStr = $debutPrecedent->toDateString();
        $finPrecedentStr = $finPrecedent->toDateString();
        $debutAnneeStr = $debutAnnee->toDateString();
        $finAnneeStr = $finAnnee->toDateString();

        foreach ($ventes as $vente) {
            $client = $vente->customer;
            $zone = $this->normalizer->resoudre($client?->zone, $vente->zone, $client?->ville);
            $dateStr = $vente->date_vente->toDateString();
            $montant = (float) $vente->montant;

            if (! isset($parZone[$zone])) {
                $parZone[$zone] = $this->zoneAccumulatorVide();
            }

            if ($dateStr >= $debutStr && $dateStr <= $finStr) {
                $parZone[$zone]['caActuel'] += $montant;
                $parZone[$zone]['commandes']++;
                if ($vente->customer_id !== null) {
                    $parZone[$zone]['clients'][$vente->customer_id] = true;
                }
            } elseif ($dateStr >= $debutPrecedentStr && $dateStr <= $finPrecedentStr) {
                $parZone[$zone]['caPrecedent'] += $montant;
            } elseif ($anneePrecedenteDisponible && $dateStr >= $debutAnneeStr && $dateStr <= $finAnneeStr) {
                $parZone[$zone]['caAnneePrecedente'] = ($parZone[$zone]['caAnneePrecedente'] ?? 0.0) + $montant;
            }

            if ($vente->customer_id !== null) {
                $achatsParClient[$vente->customer_id][] = ['date' => new DateTimeImmutable($dateStr), 'montant' => $montant];
                $nomParClient[$vente->customer_id] = $client?->nom ?? "Client #{$vente->customer_id}";

                if (! isset($dernierAchatParClient[$vente->customer_id]) || $dateStr > $dernierAchatParClient[$vente->customer_id]['dateVente']->format('Y-m-d')) {
                    $dernierAchatParClient[$vente->customer_id] = ['zone' => $zone, 'dateVente' => new DateTimeImmutable($dateStr)];
                }
            }
        }

        // Attrition per zone: a customer's zone, for churn grouping purposes,
        // is the zone resolved from their MOST RECENT sale (see class
        // docblock) — reuses the exact same per-sale resolution above rather
        // than a second, separate customer-only resolution pass.
        $achatsParZone = [];
        foreach ($dernierAchatParClient as $customerId => $info) {
            $achatsParZone[$info['zone']][] = [
                'customerId' => $customerId,
                'customerNom' => $nomParClient[$customerId],
                'achats' => $achatsParClient[$customerId],
            ];
        }

        $livraisonsParZone = $this->livraisonsParZone($companyId, $debut, $fin);

        $joursHistorique = (int) $depuis->diffInDays($dateReference);

        $zonesInput = [];
        foreach ($parZone as $zone => $accum) {
            $attrition = $this->churnDetector->detecter($achatsParZone[$zone] ?? [], $dateReference->toDateTimeImmutable());
            $livraisons = $livraisonsParZone[$zone] ?? ['nombre' => 0, 'tauxTotal' => 0.0];

            $zonesInput[] = new ZoneDataInput(
                zone: $zone,
                caActuel: $accum['caActuel'],
                caPrecedent: $accum['caPrecedent'],
                caAnneePrecedente: $accum['caAnneePrecedente'],
                nombreCommandes: $accum['commandes'],
                clientsActifs: count($accum['clients']),
                nombreLivraisons: $livraisons['nombre'],
                tauxRemplissageMoyen: $livraisons['nombre'] > 0 ? $livraisons['tauxTotal'] / $livraisons['nombre'] : null,
                attrition: $attrition,
                joursHistoriqueDisponible: $joursHistorique,
            );
        }

        $settings = CompanySettings::forCompany($companyId);

        return $this->analyzer->analyser(
            $zonesInput,
            (float) $settings->seuil_croissance_zone_pourcentage,
            (float) $settings->seuil_concentration_zone_pourcentage,
            (float) $settings->seuil_sous_exploitation_zone_pourcentage,
        );
    }

    /**
     * @return array{caActuel: float, caPrecedent: float, caAnneePrecedente: ?float, commandes: int, clients: array<int, true>}
     */
    private function zoneAccumulatorVide(): array
    {
        return ['caActuel' => 0.0, 'caPrecedent' => 0.0, 'caAnneePrecedente' => null, 'commandes' => 0, 'clients' => []];
    }

    /**
     * Nombre de livraisons + taux de remplissage moyen par zone — NOT
     * invented, NOT re-running App\Services\Transport\DeliveryPlanner's
     * ephemeral in-memory result (which is never persisted): re-derived
     * from already-persisted Delivery/DeliveryLine/Sale/Vehicle rows using
     * the EXACT SAME formula (DeliveryPlanner::calculerTauxRemplissage(),
     * reused, not reimplemented). Each Delivery belongs to exactly one zone
     * by construction (DeliveryPlanner groups by zone BEFORE assigning
     * vehicles), so the first line's customer zone is authoritative for the
     * whole delivery.
     *
     * @return array<string, array{nombre: int, tauxTotal: float}>
     */
    private function livraisonsParZone(int $companyId, CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $livraisons = Delivery::where('company_id', $companyId)
            ->whereDate('date_livraison', '>=', $debut->toDateString())
            ->whereDate('date_livraison', '<=', $fin->toDateString())
            ->with(['vehicle:id,capacite', 'lines.customer:id,zone,ville', 'lines.sale:id,quantite'])
            ->get();

        $resultat = [];

        foreach ($livraisons as $delivery) {
            $premiereLigne = $delivery->lines->first();
            if ($premiereLigne === null) {
                continue;
            }

            $client = $premiereLigne->customer;
            $zone = $this->normalizer->resoudre($client?->zone, null, $client?->ville);

            $quantiteTotale = (float) $delivery->lines->sum(fn ($ligne) => (float) ($ligne->sale?->quantite ?? 0.0));
            $capacite = (float) ($delivery->vehicle?->capacite ?? 0.0);
            $taux = $this->deliveryPlanner->calculerTauxRemplissage($quantiteTotale, $capacite);

            $resultat[$zone] ??= ['nombre' => 0, 'tauxTotal' => 0.0];
            $resultat[$zone]['nombre']++;
            $resultat[$zone]['tauxTotal'] += $taux;
        }

        return $resultat;
    }
}
