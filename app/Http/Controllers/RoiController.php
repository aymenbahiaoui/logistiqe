<?php

namespace App\Http\Controllers;

use App\Services\Roi\Results\RoiSummaryResult;
use App\Services\Roi\RoiSummaryService;
use App\Support\DureeFormatter;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Retour sur investissement" screen — /roi (business plan §15). No
 * App\Services\Plans\FeatureGate wraps this route (see routes/web.php):
 * available on every plan, Essential included — this page is the argument
 * de vente principal, not a premium feature.
 *
 * All 4 deferred props read from App\Services\Roi\RoiSummaryService, which
 * itself only ever reads App\Models\RoiGain (the registre populated nightly
 * by App\Console\Commands\CalculateRoiCommand) — no figure on this page is
 * computed ad hoc in this controller.
 */
class RoiController extends Controller
{
    public function __construct(
        private readonly RoiSummaryService $roiSummaryService,
    ) {}

    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;

        return Inertia::render('Roi', [
            'roiStats' => Inertia::defer(function () use ($companyId) {
                return $this->buildStats($this->roiSummaryService->resumer($companyId));
            }),
            'roiEvolution' => Inertia::defer(function () use ($companyId) {
                return $this->roiSummaryService->resumer($companyId)->evolutionMensuelle;
            }),
            'roiGains' => Inertia::defer(function () use ($companyId) {
                return $this->buildGains($this->roiSummaryService->resumer($companyId));
            }),
            'roiDomaines' => Inertia::defer(function () use ($companyId) {
                return $this->buildDomaines($this->roiSummaryService->resumer($companyId));
            }),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildStats(RoiSummaryResult $resume): array
    {
        $ratioTexte = fn (?float $ratio): string => $resume->enCoursDeMesure || $ratio === null
            ? 'En cours de mesure'
            : number_format($ratio, 1, ',', ' ').'x';

        return [
            [
                'key' => 'gains_du_mois',
                'label' => 'Gains ce mois-ci',
                'value' => Money::dh($resume->gainsDuMoisTotal),
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'Ventes récupérées, pertes évitées, clients récupérés et économies attribuables '
                    .'à la plateforme ce mois-ci.',
                'icon' => 'Euro',
                'color' => 'emerald',
            ],
            [
                'key' => 'roi_mensuel',
                'label' => 'ROI mensuel',
                'value' => $ratioTexte($resume->roiMensuel),
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => ($resume->roiMensuel ?? 0.0) >= 1.0,
                'note' => 'Pour 1 DH investi dans l\'abonnement ce mois-ci, combien de DH de gains estimés.',
                'icon' => 'RefreshCcw',
                'color' => 'cyan',
                'highlight' => ! $resume->enCoursDeMesure && ($resume->roiMensuel ?? 0.0) >= 1.0,
            ],
            [
                'key' => 'gains_cumules',
                'label' => 'Gains cumulés',
                'value' => Money::dhAbrege($resume->gainsCumulesTotal),
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'Depuis l\'activation de la plateforme.',
                'icon' => 'ClipboardList',
                'color' => 'blue',
            ],
            [
                'key' => 'roi_cumule',
                'label' => 'ROI cumulé',
                'value' => $ratioTexte($resume->roiCumule),
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => ($resume->roiCumule ?? 0.0) >= 1.0,
                'note' => 'Gains cumulés rapportés au coût total de l\'abonnement depuis l\'activation.',
                'icon' => 'PackageCheck',
                'color' => 'violet',
            ],
        ];
    }

    /**
     * @return array<int, array{id: int, type: string, montant: string, methode: string, confiance: string, periode: string, source: string, sourceUrl: ?string}>
     */
    private function buildGains(RoiSummaryResult $resume): array
    {
        return array_map(fn ($gain): array => [
            'id' => $gain->id,
            'type' => $gain->type->label(),
            'montant' => Money::dh($gain->montantDh),
            'methode' => $gain->methode,
            'confiance' => $gain->confiance->label(),
            'periode' => $gain->periode->translatedFormat('F Y'),
            'source' => $gain->sourceLibelle,
            'sourceUrl' => $gain->sourceUrl,
        ], $resume->gainsDetailles);
    }

    /**
     * @return array{achats: array<string, mixed>, transport: array<string, mixed>, entrepot: array<string, mixed>}
     */
    private function buildDomaines(RoiSummaryResult $resume): array
    {
        $achats = $resume->kpiAchats;
        $transport = $resume->kpiTransport;

        return [
            'achats' => [
                'delaiAnnonceMoyenJours' => $achats['delai_annonce_moyen_jours'],
                'delaiConstateMoyenJours' => $achats['delai_constate_moyen_jours'] !== null
                    ? round($achats['delai_constate_moyen_jours'], 1) : null,
                'tauxCommandesUrgentesPourcentage' => $achats['taux_commandes_urgentes_pourcentage'] !== null
                    ? round($achats['taux_commandes_urgentes_pourcentage'], 1) : null,
                'evolutionPrixAchatDisponible' => $achats['evolution_prix_achat_disponible'],
                'evolutionPrixAchatRaison' => $achats['evolution_prix_achat_raison'],
                'evolutionPrixAchatPourcentage' => $achats['evolution_prix_achat_pourcentage'],
            ],
            'transport' => [
                'nombreLivraisons' => $transport['nombre_livraisons'],
                'tauxRemplissageMoyenPourcentage' => $transport['taux_remplissage_moyen_pourcentage'] !== null
                    ? round($transport['taux_remplissage_moyen_pourcentage'], 1) : null,
                'coutParLivraisonDh' => $transport['cout_par_livraison_dh'] !== null ? Money::dh($transport['cout_par_livraison_dh']) : null,
                'coutTotalDh' => $transport['cout_total_dh'] !== null ? Money::dh($transport['cout_total_dh']) : null,
            ],
            'entrepot' => [
                'disponible' => $resume->kpiEntrepot['disponible'],
                'raison' => $resume->kpiEntrepot['raison'],
                'tempsMoyenParLigneLabel' => DureeFormatter::libelle($resume->kpiEntrepot['temps_moyen_par_ligne_secondes']),
                'tempsMoyenParCommandeLabel' => DureeFormatter::libelle($resume->kpiEntrepot['temps_moyen_par_commande_secondes']),
                'nombreSessions' => $resume->kpiEntrepot['nombre_sessions'],
            ],
        ];
    }
}
