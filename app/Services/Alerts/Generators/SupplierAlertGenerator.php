<?php

namespace App\Services\Alerts\Generators;

use App\Enums\AlertLevel;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\Alerts\AlertCandidate;
use App\Services\Alerts\AlertGenerator;
use Illuminate\Support\Collection;

/**
 * Agent Approvisionnement's AlertGenerator — detects a supplier whose last N
 * COMPLETED orders (both a promised AND an actual reception date recorded)
 * were ALL late versus their promised date. N is configurable per company
 * via CompanySettings::seuil_retards_recurrents_fournisseur (default 3),
 * following the same forCompany()-with-documented-defaults pattern already
 * used for every other Agent Stock/Dlc threshold.
 *
 * $perimetre holds SUPPLIER ids here — the only generator so far scoped by
 * something other than product ids. App\Services\Alerts\AlertGenerator's own
 * docblock documents $perimetre as generic "relevant entity ids", and
 * App\Services\Alerts\AlertEngine's resolution logic only ever filters
 * `alerts.alertable_id` against it, which is entity-agnostic — no change
 * needed there.
 *
 * ## Trigger points (both wired, see each site's own docblock)
 *
 * 1. App\Services\Achats\PurchaseOrderReceptionService, right after a
 *    reception is recorded — the natural moment new lateness data for THAT
 *    supplier appears, perimeter-scoped to it.
 * 2. App\Console\Commands\RecalculateSupplierAlertsCommand, a nightly full
 *    sweep (no perimeter) — catches a company-wide CompanySettings threshold
 *    change or a manual data correction without waiting for that supplier's
 *    next delivery, mirroring forecast:run's / dlc:recalculer's own nightly
 *    full sweeps.
 */
final class SupplierAlertGenerator implements AlertGenerator
{
    public function nomAgent(): string
    {
        return 'agent_approvisionnement';
    }

    /**
     * @param  array<int, int>|null  $perimetre  Supplier ids, not product ids — see class docblock.
     */
    public function genererAlertes(Company $company, ?array $perimetre = null): array
    {
        $query = Supplier::where('company_id', $company->id);

        if ($perimetre !== null) {
            $query->whereIn('id', $perimetre);
        }

        $seuil = CompanySettings::forCompany($company->id)->seuil_retards_recurrents_fournisseur
            ?? CompanySettings::DEFAUT_SEUIL_RETARDS_RECURRENTS_FOURNISSEUR;

        $candidats = [];

        foreach ($query->get() as $supplier) {
            $candidat = $this->evaluerFournisseur($supplier, $seuil);

            if ($candidat !== null) {
                $candidats[] = $candidat;
            }
        }

        return $candidats;
    }

    private function evaluerFournisseur(Supplier $supplier, int $seuil): ?AlertCandidate
    {
        if ($seuil < 1) {
            return null;
        }

        /** @var Collection<int, PurchaseOrder> $dernieresCommandes */
        $dernieresCommandes = PurchaseOrder::where('company_id', $supplier->company_id)
            ->where('supplier_id', $supplier->id)
            ->whereNotNull('date_promise')
            ->whereNotNull('date_reception_reelle')
            ->orderByDesc('date_commande')
            ->limit($seuil)
            ->get();

        if ($dernieresCommandes->count() < $seuil) {
            return null;
        }

        $toutesEnRetard = $dernieresCommandes->every(
            fn (PurchaseOrder $po): bool => $po->date_reception_reelle->startOfDay()->gt($po->date_promise->startOfDay()),
        );

        if (! $toutesEnRetard) {
            return null;
        }

        $retardMoyenJours = $dernieresCommandes->avg(
            fn (PurchaseOrder $po): int => $po->date_promise->startOfDay()->diffInDays($po->date_reception_reelle->startOfDay()),
        );

        return new AlertCandidate(
            type: 'retards_recurrents_fournisseur',
            niveau: AlertLevel::Vigilance,
            alertableType: Supplier::class,
            alertableId: $supplier->id,
            titre: sprintf('Fournisseur %s : retards récurrents sur %s.', $supplier->nom, $this->libellePeriode($seuil)),
            explication: sprintf(
                'Les %d dernières commandes reçues auprès de %s sont toutes arrivées après la date promise '.
                    '(retard moyen de %.1f jour(s)). Ce fournisseur devient difficile à planifier et fragilise '.
                    'les points de commande calculés pour ses produits.',
                $seuil,
                $supplier->nom,
                $retardMoyenJours,
            ),
            actionRecommandee: 'Renégocier les délais annoncés avec ce fournisseur ou envisager un fournisseur '.
                'alternatif pour les produits concernés.',
            echeance: null,
            donnees: [
                'nombreCommandesAnalysees' => $seuil,
                'retardMoyenJours' => round($retardMoyenJours, 1),
            ],
        );
    }

    private function libellePeriode(int $seuil): string
    {
        if ($seuil === 1) {
            return 'la dernière commande';
        }

        return sprintf('les %s dernières commandes', $this->nombreEnLettres($seuil));
    }

    private function nombreEnLettres(int $n): string
    {
        return match ($n) {
            2 => 'deux',
            3 => 'trois',
            4 => 'quatre',
            5 => 'cinq',
            6 => 'six',
            7 => 'sept',
            8 => 'huit',
            9 => 'neuf',
            10 => 'dix',
            default => (string) $n,
        };
    }
}
