<?php

namespace App\Services\Dlc;

use App\Enums\DlcEscalationLevel;
use App\Services\Dlc\Results\DlcLotRiskResult;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

/**
 * Deeper, rotation-aware, monetary analysis of one perishable lot's
 * expiry risk — pure PHP, no Eloquent (see App\Jobs\RecalculateDlcRisk for
 * the Eloquent-aware assembler that builds DlcLotAnalysisInput and persists
 * this class's output). Composes
 * App\Services\Logistics\SalesVelocityCalculator's already-computed output
 * (via DlcLotAnalysisInput::$vitesseVenteRetenue) rather than
 * re-implementing any velocity math — mirrors the same architectural split
 * already used by App\Services\Inventory\StockClassifier.
 *
 * This is a DIFFERENT, complementary concern from
 * App\Services\Inventory\StockClassifier's `DlcProche` status: that status
 * is a coarse, single-status-per-PRODUCT signal (any lot within N days of
 * its DLC), still shown as-is on the /stock page. This analyzer is a
 * quantified, per-LOT assessment (real velocity vs. real days remaining vs.
 * real value at risk) — see App\Services\Alerts\Generators\
 * StockAlertGenerator's docblock for how the two are reconciled at the
 * alerting layer (this module now owns DLC alerting entirely).
 *
 * ## Core formulas
 *
 * - joursRestants = jours calendaires entre la date de référence et la DLC
 *   du lot (peut être négatif si la DLC est déjà dépassée).
 * - joursNecessaires = quantité disponible du lot / vitesse de vente
 *   retenue du produit.
 * - ratio = joursRestants / joursNecessaires.
 *
 * ## Zero-velocity edge case (explicit judgment call)
 *
 * A product with 0.0 retained sales velocity and a real, upcoming DLC is
 * a genuine, maximally urgent situation — at the current pace, the lot will
 * NEVER sell out before expiring, which is worse than a slow-but-nonzero
 * pace. Rather than treat "divide by zero" as an error or silently coerce
 * it to some large-but-finite number, `joursNecessaires`/`ratio` are left
 * `null` (documented on DlcLotRiskResult as "jamais"/"never" rather than an
 * unknown), and the escalation level is forced straight to `Liquidation`
 * (the most severe stage) regardless of how many days remain until the
 * DLC — a lot that is not moving at all needs the most aggressive
 * intervention available, not a "wait and see".
 *
 * ## Value-at-risk formula (explicit judgment call)
 *
 * `quantiteNonEcoulee` = max(0, quantiteDisponible - vitesse × joursRestants)
 * — the quantity that would still be on the shelf at the DLC date if sales
 * continue at the current pace (0 when the pace is fast enough to clear the
 * lot in time, or when joursRestants is already <= 0 — in which case the
 * "sellable window" is over and the FULL remaining quantity is at risk).
 *
 * `valeurARisque` = quantiteNonEcoulee × prixAchat — valued at COST, not at
 * sale price: this figure represents a potential WRITE-OFF (stock that must
 * be thrown away or heavily discounted below cost), i.e. money already
 * spent that would be lost, not revenue that was merely hoped for. Valuing
 * at sale price would overstate the loss by including a profit margin that
 * was never actually at risk of being "lost" in the accounting sense.
 */
final class DlcRiskAnalyzer
{
    /**
     * Precondition (enforced by the caller, see App\Jobs\RecalculateDlcRisk,
     * which only ever selects lots with `quantite_disponible > 0`):
     * `$input->quantiteDisponible` must be strictly positive. A lot with
     * nothing left in stock isn't "at risk" of anything — it's simply not
     * this analyzer's concern.
     */
    public function analyser(DlcLotAnalysisInput $input, ?DateTimeImmutable $dateReference = null): DlcLotRiskResult
    {
        $dateReference = CarbonImmutable::instance($dateReference ?? new DateTimeImmutable());
        $dlc = CarbonImmutable::instance($input->dlc)->startOfDay();
        $reference = $dateReference->startOfDay();

        $joursRestants = (int) floor(($dlc->timestamp - $reference->timestamp) / 86400);

        $vitesseNulle = $input->vitesseVenteRetenue <= 0.0;

        // quantiteDisponible > 0 is a caller-enforced precondition (see the
        // method docblock), so joursNecessaires is always strictly positive
        // here whenever vitesse > 0 — no further null-guard needed.
        $joursNecessaires = $vitesseNulle ? null : $input->quantiteDisponible / $input->vitesseVenteRetenue;
        $ratio = $vitesseNulle ? null : $joursRestants / $joursNecessaires;

        $niveau = $vitesseNulle
            ? DlcEscalationLevel::Liquidation
            : $this->escalade($ratio, $input->seuilRatioPromotion, $input->seuilRatioDestockage, $input->seuilRatioLiquidation);

        $venduDiciDlc = $vitesseNulle ? 0.0 : $input->vitesseVenteRetenue * max(0, $joursRestants);
        $quantiteNonEcoulee = max(0.0, $input->quantiteDisponible - $venduDiciDlc);
        $valeurARisque = $quantiteNonEcoulee * $input->prixAchat;

        $explication = $this->expliquer($input, $joursRestants, $joursNecessaires, $ratio, $niveau, $vitesseNulle);
        $action = $this->actionRecommandee($input, $niveau, $dlc, $quantiteNonEcoulee);

        return new DlcLotRiskResult(
            stockItemId: $input->stockItemId,
            productId: $input->productId,
            productDesignation: $input->productDesignation,
            joursRestants: $joursRestants,
            joursNecessaires: $joursNecessaires,
            ratio: $ratio,
            niveauEscalade: $niveau,
            quantiteNonEcoulee: $quantiteNonEcoulee,
            valeurARisque: $valeurARisque,
            confidence: $input->confidenceVitesse,
            explication: $explication,
            actionRecommandee: $action,
        );
    }

    private function escalade(float $ratio, float $seuilPromotion, float $seuilDestockage, float $seuilLiquidation): DlcEscalationLevel
    {
        return match (true) {
            $ratio >= $seuilPromotion => DlcEscalationLevel::VenteNormaleRenforcee,
            $ratio >= $seuilDestockage => DlcEscalationLevel::Promotion,
            $ratio >= $seuilLiquidation => DlcEscalationLevel::Destockage,
            default => DlcEscalationLevel::Liquidation,
        };
    }

    private function expliquer(
        DlcLotAnalysisInput $input,
        int $joursRestants,
        ?float $joursNecessaires,
        ?float $ratio,
        DlcEscalationLevel $niveau,
        bool $vitesseNulle,
    ): string {
        $joursTxt = $joursRestants >= 0
            ? sprintf('%d jour(s)', $joursRestants)
            : sprintf('%d jour(s) (dépassée)', $joursRestants);

        if ($vitesseNulle) {
            return sprintf(
                'Ce lot de %s (%s unités) atteint sa DLC dans %s, mais ce produit n\'a enregistré aucune vente '.
                    'récente : au rythme actuel, il ne s\'écoulera jamais avant péremption. Niveau %s retenu par '.
                    'défaut, la situation la plus urgente possible.',
                $input->productDesignation,
                number_format($input->quantiteDisponible, 0, ',', ' '),
                $joursTxt,
                $niveau->label(),
            );
        }

        return sprintf(
            'Ce lot de %s (%s unités) atteint sa DLC dans %s. À la vitesse de vente retenue (%s unités/jour), '.
                'il faudrait %s jour(s) pour l\'écouler entièrement (ratio %s) : niveau %s.',
            $input->productDesignation,
            number_format($input->quantiteDisponible, 0, ',', ' '),
            $joursTxt,
            number_format($input->vitesseVenteRetenue, 2, ',', ' '),
            number_format($joursNecessaires, 1, ',', ' '),
            number_format($ratio, 2, ',', ' '),
            $niveau->label(),
        );
    }

    private function actionRecommandee(
        DlcLotAnalysisInput $input,
        DlcEscalationLevel $niveau,
        CarbonImmutable $dlc,
        float $quantiteNonEcoulee,
    ): string {
        $dateTxt = FrenchDateFormatter::jourMois($dlc);
        $quantiteTxt = number_format($quantiteNonEcoulee, 0, ',', ' ');

        return match ($niveau) {
            DlcEscalationLevel::VenteNormaleRenforcee => sprintf(
                'Poursuivre la vente normale, avec une mise en avant légère de ce lot d\'ici le %s pour garder '.
                    'de la marge de sécurité.',
                $dateTxt,
            ),
            DlcEscalationLevel::Promotion => sprintf(
                'Lancer une promotion de -20%% sur ce lot d\'ici le %s pour écouler les %s unités restantes '.
                    'avant expiration.',
                $dateTxt,
                $quantiteTxt,
            ),
            DlcEscalationLevel::Destockage => sprintf(
                'Organiser un déstockage prioritaire (promotion de -40%%, mise en avant en caisse) sur ce lot '.
                    'd\'ici le %s : au rythme actuel, %s unités resteront invendues.',
                $dateTxt,
                $quantiteTxt,
            ),
            DlcEscalationLevel::Liquidation => sprintf(
                'Lancer une liquidation immédiate (remise d\'au moins -60%%, don ou déclassement) de ce lot : '.
                    'sans action urgente, %s unités seront perdues à la DLC du %s.',
                $quantiteTxt,
                $dateTxt,
            ),
        };
    }
}
