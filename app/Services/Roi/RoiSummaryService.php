<?php

namespace App\Services\Roi;

use App\Enums\TypeGainRoi;
use App\Models\Alert;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DlcLossHistoryEntry;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\RoiGain;
use App\Models\Supplier;
use App\Services\Achats\PrixAchatAnalyzer;
use App\Services\Entrepot\PickingStatsService;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Logistics\Confidence;
use App\Services\Roi\Results\RoiGainDetailResult;
use App\Services\Roi\Results\RoiSummaryResult;
use App\Services\Roi\Support\CommandeUrgenteClassifier;
use App\Services\Transport\DeliveryPlanner;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Read side of business plan §15's ROI feature — everything App\Http\
 * Controllers\RoiController and Agent Exécutif's narrative show is read
 * from here, which itself only ever reads App\Models\RoiGain (the registre
 * — see App\Console\Commands\CalculateRoiCommand for how it's populated).
 * This service NEVER recomputes a gain; it aggregates/presents what the
 * calculators already decided and persisted.
 *
 * Cached via the SAME versioned counter as Agent Exécutif/Geographie
 * (ExecutiveSummaryCacheVersion), so an import, a nightly recompute, etc.
 * invalidates this alongside everything else, per the mission's explicit
 * instruction.
 */
final class RoiSummaryService
{
    private const CACHE_TTL_HEURES = 6;

    private const MOIS_EVOLUTION = 6;

    private const PERIODE_TRANSPORT_JOURS = 30;

    public function __construct(
        private readonly ExecutiveSummaryCacheVersion $cacheVersion,
        private readonly DeliveryPlanner $deliveryPlanner,
        private readonly CommandeUrgenteClassifier $commandeUrgenteClassifier,
        private readonly PrixAchatAnalyzer $prixAchatAnalyzer,
        private readonly PickingStatsService $pickingStats,
    ) {}

    public function resumer(int $companyId, ?CarbonImmutable $dateReference = null): RoiSummaryResult
    {
        $dateReference ??= CarbonImmutable::now();
        $version = $this->cacheVersion->version($companyId);
        $cle = sprintf('roi_resume:%d:%s:%d', $companyId, $dateReference->toDateString(), $version);

        return Cache::remember($cle, now()->addHours(self::CACHE_TTL_HEURES), fn () => $this->calculer($companyId, $dateReference));
    }

    /**
     * The single sentence Agent Exécutif's narrative may include (see
     * App\Services\Executive\ExecutiveSummaryService). Null whenever
     * `enCoursDeMesure` (nothing meaningful to report yet).
     */
    public function phraseNarrative(int $companyId, ?CarbonImmutable $dateReference = null): ?string
    {
        return $this->resumer($companyId, $dateReference)->phraseNarrative;
    }

    private function calculer(int $companyId, CarbonImmutable $dateReference): RoiSummaryResult
    {
        $company = Company::find($companyId);
        $activation = $company?->activated_at !== null ? CarbonImmutable::parse($company->activated_at) : null;

        if ($activation === null) {
            return $this->resultatVide();
        }

        $moisPleinsEcoules = $activation->diffInMonths($dateReference);
        $enCoursDeMesure = $moisPleinsEcoules < 1;

        $debutMoisCourant = $dateReference->startOfMonth();

        $gainsDuMois = RoiGain::where('company_id', $companyId)
            ->whereDate('periode', $debutMoisCourant->toDateString())
            ->get();

        $gainsDuMoisParType = [];
        foreach (TypeGainRoi::cases() as $type) {
            $gainsDuMoisParType[$type->value] = (float) $gainsDuMois->where('type', $type)->sum('montant_dh');
        }
        $gainsDuMoisTotal = array_sum($gainsDuMoisParType);

        $gainsCumulesTotal = (float) RoiGain::where('company_id', $companyId)
            ->whereDate('periode', '>=', $activation->startOfMonth()->toDateString())
            ->sum('montant_dh');

        $prixMensuel = $company->plan->prixMensuelDh();

        $roiMensuel = null;
        $roiCumule = null;
        $phraseNarrative = null;

        if (! $enCoursDeMesure) {
            $roiMensuel = $prixMensuel > 0.0 ? $gainsDuMoisTotal / $prixMensuel : null;

            $coutTotalInvesti = $prixMensuel * max(1, $moisPleinsEcoules);
            $roiCumule = $coutTotalInvesti > 0.0 ? $gainsCumulesTotal / $coutTotalInvesti : null;

            $phraseNarrative = $this->composerPhraseNarrative(
                $gainsDuMois,
                $gainsDuMoisParType,
                $roiMensuel,
            );
        }

        $evolutionMensuelle = $this->evolutionMensuelle($companyId, $activation, $dateReference);
        $gainsDetailles = $this->gainsDetailles($companyId);

        return new RoiSummaryResult(
            enCoursDeMesure: $enCoursDeMesure,
            gainsDuMoisParType: $gainsDuMoisParType,
            gainsDuMoisTotal: $gainsDuMoisTotal,
            gainsCumulesTotal: $gainsCumulesTotal,
            roiMensuel: $roiMensuel,
            roiCumule: $roiCumule,
            phraseNarrative: $phraseNarrative,
            evolutionMensuelle: $evolutionMensuelle,
            gainsDetailles: $gainsDetailles,
            kpiAchats: $this->kpiAchats($companyId, $activation, $dateReference),
            kpiTransport: $this->kpiTransport($companyId, $dateReference),
            kpiEntrepot: $this->kpiEntrepot($company),
        );
    }

    private function resultatVide(): RoiSummaryResult
    {
        return new RoiSummaryResult(
            enCoursDeMesure: true,
            gainsDuMoisParType: [],
            gainsDuMoisTotal: 0.0,
            gainsCumulesTotal: 0.0,
            roiMensuel: null,
            roiCumule: null,
            phraseNarrative: null,
            evolutionMensuelle: [],
            gainsDetailles: [],
            kpiAchats: $this->kpiAchatsNonDisponible(),
            kpiTransport: ['nombre_livraisons' => 0, 'taux_remplissage_moyen_pourcentage' => null, 'cout_par_livraison_dh' => null, 'cout_total_dh' => null],
            kpiEntrepot: [
                'disponible' => false,
                'raison' => 'Société non encore activée.',
                'temps_moyen_par_ligne_secondes' => null,
                'temps_moyen_par_commande_secondes' => null,
                'nombre_sessions' => 0,
            ],
        );
    }

    /**
     * @param  Collection<int, RoiGain>  $gainsDuMois
     * @param  array<string, float>  $gainsDuMoisParType
     */
    private function composerPhraseNarrative(Collection $gainsDuMois, array $gainsDuMoisParType, ?float $roiMensuel): ?string
    {
        $rupturesEvitees = $gainsDuMois->where('type', TypeGainRoi::VenteRecuperee)->count();
        $clientsRecuperes = $gainsDuMois->where('type', TypeGainRoi::ClientRecupere)->count();
        $pertesEviteesDh = $gainsDuMoisParType[TypeGainRoi::PerteEvitee->value] ?? 0.0;

        $evitees = [];
        if ($rupturesEvitees > 0) {
            $evitees[] = sprintf('%d rupture%s', $rupturesEvitees, $rupturesEvitees > 1 ? 's' : '');
        }
        if ($pertesEviteesDh >= 1.0) {
            $evitees[] = sprintf('%s de pertes sur DLC', Money::dh($pertesEviteesDh));
        }

        $recuperes = [];
        if ($clientsRecuperes > 0) {
            $recuperes[] = sprintf('%d client%s régulier%s', $clientsRecuperes, $clientsRecuperes > 1 ? 's' : '', $clientsRecuperes > 1 ? 's' : '');
        }

        if (($evitees === [] && $recuperes === []) || $roiMensuel === null) {
            return null;
        }

        $parties = [];
        if ($evitees !== []) {
            $parties[] = 'd\'éviter '.$this->joindreAvecEt($evitees);
        }
        if ($recuperes !== []) {
            $parties[] = 'de récupérer '.$this->joindreAvecEt($recuperes);
        }

        $texteActions = 'la plateforme a permis '.implode(', et ', $parties);

        return sprintf(
            'Ce mois-ci, %s. Pour 1 DH investi dans la plateforme, %s DH de gains estimés.',
            $texteActions,
            number_format($roiMensuel, 1, ',', ' '),
        );
    }

    /**
     * @param  list<string>  $items
     */
    private function joindreAvecEt(array $items): string
    {
        if (count($items) === 1) {
            return $items[0];
        }

        $dernier = array_pop($items);

        return implode(', ', $items).' et '.$dernier;
    }

    /**
     * @return list<array{mois: string, total: float}>
     */
    private function evolutionMensuelle(int $companyId, CarbonImmutable $activation, CarbonImmutable $dateReference): array
    {
        $totaux = RoiGain::where('company_id', $companyId)
            ->where('periode', '>=', $activation->startOfMonth()->toDateString())
            ->selectRaw('periode, SUM(montant_dh) as total')
            ->groupBy('periode')
            ->pluck('total', 'periode');

        $evolution = [];
        $curseur = $dateReference->startOfMonth()->subMonths(self::MOIS_EVOLUTION - 1);

        for ($i = 0; $i < self::MOIS_EVOLUTION; $i++) {
            $mois = $curseur->addMonths($i);
            if ($mois->lt($activation->startOfMonth())) {
                continue;
            }

            $cle = $mois->toDateString();
            $evolution[] = ['mois' => $mois->format('Y-m'), 'total' => (float) ($totaux[$cle] ?? 0.0)];
        }

        return $evolution;
    }

    /**
     * @return list<RoiGainDetailResult>
     */
    private function gainsDetailles(int $companyId): array
    {
        $gains = RoiGain::where('company_id', $companyId)
            ->orderByDesc('periode')
            ->orderByDesc('calcule_le')
            ->limit(50)
            ->get();

        return $gains->map(fn (RoiGain $gain) => new RoiGainDetailResult(
            id: $gain->id,
            type: $gain->type,
            montantDh: (float) $gain->montant_dh,
            methode: $gain->methode,
            confiance: Confidence::tryFrom($gain->confiance) ?? Confidence::Faible,
            periode: CarbonImmutable::parse($gain->periode),
            sourceLibelle: $this->sourceLibelle($gain),
            sourceUrl: $this->sourceUrl($gain),
        ))->all();
    }

    private function sourceLibelle(RoiGain $gain): string
    {
        return match ($gain->source_type) {
            Alert::class => "Alerte #{$gain->source_id}",
            Customer::class => Customer::find($gain->source_id)?->nom ?? "Client #{$gain->source_id}",
            DlcLossHistoryEntry::class => 'Suivi DLC mensuel',
            'periode' => 'Ensemble de la société',
            default => (string) $gain->source_type,
        };
    }

    private function sourceUrl(RoiGain $gain): ?string
    {
        // Pas de page de détail par alerte/commande dédiée dans ce
        // frontend (voir docs/methodologie-roi.md) : lien vers l'écran le
        // plus proche existant plutôt qu'un lien profond inexistant.
        return match ($gain->source_type) {
            Alert::class => '/alertes',
            DlcLossHistoryEntry::class => '/dlc',
            default => null,
        };
    }

    /**
     * @return array{delai_annonce_moyen_jours: ?float, delai_constate_moyen_jours: ?float, taux_commandes_urgentes_pourcentage: ?float, evolution_prix_achat_disponible: bool, evolution_prix_achat_raison: ?string, evolution_prix_achat_pourcentage: ?float}
     */
    private function kpiAchats(int $companyId, CarbonImmutable $activation, CarbonImmutable $dateReference): array
    {
        $delaiAnnonceMoyen = (float) Supplier::where('company_id', $companyId)->avg('delai_annonce_jours');

        $commandesRecues = PurchaseOrder::where('company_id', $companyId)
            ->whereNotNull('date_reception_reelle')
            ->get(['date_commande', 'date_reception_reelle']);

        $delaiConstateMoyen = $commandesRecues->isNotEmpty()
            ? $commandesRecues->avg(fn (PurchaseOrder $c) => CarbonImmutable::parse($c->date_commande)->diffInDays(CarbonImmutable::parse($c->date_reception_reelle)))
            : null;

        $commandesActuelles = PurchaseOrder::where('company_id', $companyId)
            ->whereDate('date_commande', '>=', $activation->toDateString())
            ->whereDate('date_commande', '<=', $dateReference->toDateString())
            ->get(['date_commande', 'date_promise']);

        $seuilJours = (int) CompanySettings::forCompany($companyId)->seuil_commande_urgente_jours;
        $tauxUrgence = null;
        if ($commandesActuelles->isNotEmpty()) {
            $urgentes = $commandesActuelles->filter(fn (PurchaseOrder $c) => $this->commandeUrgenteClassifier->estUrgente($c, $seuilJours))->count();
            $tauxUrgence = ($urgentes / $commandesActuelles->count()) * 100.0;
        }

        $evolutionPrix = $this->evolutionPrixAchatMoyenne($companyId, $dateReference);

        return [
            'delai_annonce_moyen_jours' => $delaiAnnonceMoyen > 0.0 ? $delaiAnnonceMoyen : null,
            'delai_constate_moyen_jours' => $delaiConstateMoyen,
            'taux_commandes_urgentes_pourcentage' => $tauxUrgence,
            'evolution_prix_achat_disponible' => $evolutionPrix !== null,
            'evolution_prix_achat_raison' => $evolutionPrix !== null ? null
                : 'Pas assez de commandes avec un prix renseigné sur au moins deux mois distincts — les prix '
                    .'ne sont conservés que depuis la mise en place de ce suivi, jamais reconstitués rétroactivement.',
            'evolution_prix_achat_pourcentage' => $evolutionPrix,
        ];
    }

    private function kpiAchatsNonDisponible(): array
    {
        return [
            'delai_annonce_moyen_jours' => null,
            'delai_constate_moyen_jours' => null,
            'taux_commandes_urgentes_pourcentage' => null,
            'evolution_prix_achat_disponible' => false,
            'evolution_prix_achat_raison' => 'Société non encore activée.',
            'evolution_prix_achat_pourcentage' => null,
        ];
    }

    /**
     * Phase 2 §1 — company-wide average price-evolution %, across every
     * product with at least two distinct months of real price data
     * (App\Services\Achats\PrixAchatAnalyzer). Null when none qualify yet —
     * never a fabricated 0%. Bounded to products that genuinely have priced
     * lines (one query), never the whole catalogue.
     */
    private function evolutionPrixAchatMoyenne(int $companyId, CarbonImmutable $dateReference): ?float
    {
        $productIds = PurchaseOrderLine::where('company_id', $companyId)
            ->where(function ($q) {
                $q->whereNotNull('prix_unitaire_recu')->orWhereNotNull('prix_unitaire_commande');
            })
            ->distinct()
            ->pluck('product_id');

        if ($productIds->isEmpty()) {
            return null;
        }

        $variations = [];
        foreach ($productIds as $productId) {
            $evolution = $this->prixAchatAnalyzer->evolutionProduit($companyId, $productId, null, $dateReference);

            if ($evolution->disponible && $evolution->variationRecentePourcentage !== null) {
                $variations[] = $evolution->variationRecentePourcentage;
            }
        }

        if ($variations === []) {
            return null;
        }

        return round(array_sum($variations) / count($variations), 1);
    }

    /**
     * @return array{nombre_livraisons: int, taux_remplissage_moyen_pourcentage: ?float, cout_par_livraison_dh: ?float, cout_total_dh: ?float}
     */
    private function kpiTransport(int $companyId, CarbonImmutable $dateReference): array
    {
        $debut = $dateReference->subDays(self::PERIODE_TRANSPORT_JOURS - 1);

        $livraisons = Delivery::where('company_id', $companyId)
            ->whereDate('date_livraison', '>=', $debut->toDateString())
            ->whereDate('date_livraison', '<=', $dateReference->toDateString())
            ->with(['vehicle:id,capacite', 'lines.sale:id,quantite'])
            ->get();

        $nombre = $livraisons->count();
        $tauxTotal = 0.0;

        foreach ($livraisons as $livraison) {
            $quantiteTotale = (float) $livraison->lines->sum(fn ($ligne) => (float) ($ligne->sale?->quantite ?? 0.0));
            $capacite = (float) ($livraison->vehicle?->capacite ?? 0.0);
            $tauxTotal += $this->deliveryPlanner->calculerTauxRemplissage($quantiteTotale, $capacite);
        }

        $tauxMoyen = $nombre > 0 ? $tauxTotal / $nombre : null;

        $coutParLivraison = CompanySettings::forCompany($companyId)->cout_par_livraison_dh;

        return [
            'nombre_livraisons' => $nombre,
            'taux_remplissage_moyen_pourcentage' => $tauxMoyen,
            'cout_par_livraison_dh' => $coutParLivraison !== null ? (float) $coutParLivraison : null,
            'cout_total_dh' => $coutParLivraison !== null ? (float) $coutParLivraison * $nombre : null,
        ];
    }

    /**
     * Phase 2 §3 — App\Services\Entrepot\PickingStatsService unlocked this
     * KPI: as soon as at least one App\Models\PickingSession has been timed
     * (see App\Http\Controllers\PickingSessionController), the real average
     * picking time replaces the "not available" placeholder below — never
     * a fabricated estimate before that.
     *
     * @return array{disponible: bool, raison: ?string, temps_moyen_par_ligne_secondes: ?float, temps_moyen_par_commande_secondes: ?float, nombre_sessions: int}
     */
    private function kpiEntrepot(Company $company): array
    {
        $stats = $this->pickingStats->resume($company);

        if ($stats->nombreSessions === 0) {
            return [
                'disponible' => false,
                'raison' => 'Non disponible dans les données actuelles : aucune préparation de commande '
                    .'chronométrée sur les 90 derniers jours. Démarrer/terminer la préparation depuis '
                    .'l\'écran Livraisons permet de mesurer ce temps et la productivité qui en découle.',
                'temps_moyen_par_ligne_secondes' => null,
                'temps_moyen_par_commande_secondes' => null,
                'nombre_sessions' => 0,
            ];
        }

        return [
            'disponible' => true,
            'raison' => null,
            'temps_moyen_par_ligne_secondes' => $stats->tempsMoyenParLigneSecondes,
            'temps_moyen_par_commande_secondes' => $stats->tempsMoyenParCommandeSecondes,
            'nombre_sessions' => $stats->nombreSessions,
        ];
    }
}
