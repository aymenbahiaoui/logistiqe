<?php

namespace App\Services\Roi;

use App\Enums\MovementType;
use App\Enums\StockClassificationStatus;
use App\Enums\TypeGainRoi;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\Product;
use App\Models\RoiStockBaseline;
use App\Models\Sale;
use App\Models\StockClassification;
use App\Models\StockMovement;
use App\Services\Logistics\Confidence;
use App\Services\Logistics\SalesVelocityCalculator;
use App\Services\Logistics\StockCoverageCalculator;
use App\Services\Roi\Contracts\GainCalculator;
use App\Services\Roi\Results\GainCalcule;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

/**
 * §2d — surstock réduit. Compare la valeur du stock en surstock à une
 * référence unique par société (App\Models\RoiStockBaseline), jamais
 * recalculée une fois capturée. Voir docs/methodologie-roi.md pour la
 * reconstitution de cette référence à la date d'activation.
 *
 * Une baisse de stock due à une RUPTURE n'est jamais comptée comme une
 * économie : un produit qui contribuait à la référence mais qui est
 * aujourd'hui en risque de rupture est exclu de la comparaison (des deux
 * côtés), plutôt que de laisser sa disparition du surstock se faire passer
 * pour un désengorgement volontaire.
 */
final class EconomieStockCalculator implements GainCalculator
{
    public function calculer(int $companyId, CarbonImmutable $dateReference): array
    {
        $company = Company::find($companyId);
        if ($company === null || $company->activated_at === null) {
            return [];
        }

        $baseline = RoiStockBaseline::where('company_id', $companyId)->first()
            ?? $this->capturerReference($companyId, CarbonImmutable::parse($company->activated_at), $dateReference);

        $statutsParProduit = StockClassification::where('company_id', $companyId)->pluck('statut', 'product_id');

        $baselineEligible = 0.0;
        foreach ($baseline->detail_produits as $productId => $valeur) {
            // Builder::pluck() still hydrates through the model's cast for
            // `statut` (App\Enums\StockClassificationStatus), so this is
            // already an enum instance here, not a raw string.
            $statut = $statutsParProduit[(int) $productId] ?? null;
            if ($statut === StockClassificationStatus::RisqueRupture) {
                continue;
            }
            $baselineEligible += (float) $valeur;
        }

        ['total' => $valeurActuelle] = $this->valeurSurstockActuelle($companyId);

        $reduction = max(0.0, $baselineEligible - $valeurActuelle);
        if ($reduction <= 0.0) {
            return [];
        }

        $tauxAnnuel = (float) CompanySettings::forCompany($companyId)->taux_cout_possession_stock_pourcentage / 100.0;
        $montantMensuel = $reduction * $tauxAnnuel / 12.0;

        if ($montantMensuel <= 0.0) {
            return [];
        }

        return [new GainCalcule(
            type: TypeGainRoi::EconomieStock,
            sourceType: 'periode',
            sourceId: (int) $dateReference->format('Ym'),
            montantDh: $montantMensuel,
            methode: sprintf(
                'Baisse de la valeur du stock en surstock depuis la référence du %s (%s), '
                    .'× taux de coût de possession annuel (%.1f%%), proratisé au mois. '
                    .'Produits tombés en risque de rupture depuis la référence exclus du calcul.',
                $baseline->mesuree_le->toDateString(),
                $baseline->methode,
                $tauxAnnuel * 100,
            ),
            donneesCalcul: [
                'valeur_reference_eligible_dh' => $baselineEligible,
                'valeur_actuelle_dh' => $valeurActuelle,
                'reduction_dh' => $reduction,
                'taux_cout_possession_annuel_pourcentage' => $tauxAnnuel * 100,
            ],
            confiance: Confidence::tryFrom($baseline->confiance) ?? Confidence::Faible,
            periode: $dateReference->startOfMonth(),
        )];
    }

    private function capturerReference(int $companyId, CarbonImmutable $activation, CarbonImmutable $dateReference): RoiStockBaseline
    {
        $settings = CompanySettings::forCompany($companyId);
        $seuilSurstockJours = (int) $settings->seuil_surstock_jours_couverture;

        $dernierAjustementParProduit = StockMovement::where('company_id', $companyId)
            ->where('type', MovementType::Ajustement)
            ->where('date_mouvement', '<=', $activation)
            ->orderBy('date_mouvement')
            ->get(['product_id', 'quantite'])
            ->groupBy('product_id')
            ->map(fn ($groupe) => (float) $groupe->last()->quantite);

        if ($dernierAjustementParProduit->isEmpty()) {
            return $this->capturerReferenceParRepli($companyId, $dateReference);
        }

        $produits = Product::where('company_id', $companyId)
            ->whereIn('id', $dernierAjustementParProduit->keys())
            ->get(['id', 'prix_achat']);

        $ventesParProduit = Sale::where('company_id', $companyId)
            ->where('date_vente', '<', $activation->toDateString())
            ->whereIn('product_id', $produits->pluck('id'))
            ->get(['product_id', 'date_vente', 'quantite'])
            ->groupBy('product_id');

        $velociteCalculateur = new SalesVelocityCalculator();
        $couvertureCalculateur = new StockCoverageCalculator();

        $detail = [];
        $confiances = [];

        foreach ($produits as $produit) {
            $quantite = (float) ($dernierAjustementParProduit[$produit->id] ?? 0.0);
            if ($quantite <= 0.0) {
                continue;
            }

            $faits = ($ventesParProduit[$produit->id] ?? collect())
                ->map(fn ($vente) => [
                    'date' => new DateTimeImmutable($vente->date_vente->toDateString()),
                    'quantite' => (float) $vente->quantite,
                ])
                ->all();

            $vitesse = $velociteCalculateur->calculer($faits, $activation->toDateTimeImmutable());
            $couverture = $couvertureCalculateur->calculer($quantite, $vitesse);

            if ($couverture->joursDeCouverture !== null && $couverture->joursDeCouverture >= $seuilSurstockJours) {
                $detail[$produit->id] = round($quantite * (float) $produit->prix_achat, 2);
                $confiances[] = $couverture->confidence;
            }
        }

        $confiance = $confiances === [] ? Confidence::Moyenne : Confidence::laPlusFaible(...$confiances);

        return RoiStockBaseline::create([
            'company_id' => $companyId,
            'valeur_surstock_reference_dh' => array_sum($detail),
            'detail_produits' => $detail,
            'mesuree_le' => $activation,
            'methode' => 'Reconstituée à partir des mouvements de stock d\'activation et de la vitesse de '
                .'vente antérieure à l\'activation.',
            'confiance' => $confiance->value,
        ]);
    }

    private function capturerReferenceParRepli(int $companyId, CarbonImmutable $dateReference): RoiStockBaseline
    {
        ['total' => $total, 'detail' => $detail] = $this->valeurSurstockActuelle($companyId);

        return RoiStockBaseline::create([
            'company_id' => $companyId,
            'valeur_surstock_reference_dh' => $total,
            'detail_produits' => $detail,
            'mesuree_le' => $dateReference,
            'methode' => 'Référence non reconstituable à la date d\'activation (aucun mouvement de stock '
                .'disponible) — mesurée au premier calcul de ROI, confiance faible.',
            'confiance' => Confidence::Faible->value,
        ]);
    }

    /**
     * @return array{total: float, detail: array<int, float>}
     */
    private function valeurSurstockActuelle(int $companyId): array
    {
        $produits = StockClassification::where('company_id', $companyId)
            ->where('statut', StockClassificationStatus::Surstock)
            ->with('product:id,prix_achat')
            ->get(['product_id']);

        $detail = [];
        $total = 0.0;

        foreach ($produits as $classification) {
            $produit = $classification->product;
            if ($produit === null) {
                continue;
            }

            $quantite = (float) $produit->totalStockDisponible();
            $valeur = round($quantite * (float) $produit->prix_achat, 2);
            $detail[$produit->id] = $valeur;
            $total += $valeur;
        }

        return ['total' => $total, 'detail' => $detail];
    }
}
