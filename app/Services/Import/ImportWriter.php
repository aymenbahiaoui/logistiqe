<?php

namespace App\Services\Import;

use App\Enums\MovementType;
use App\Enums\SalesTargetScope;
use App\Models\Customer;
use App\Models\DataImport;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Sale;
use App\Models\SalesTarget;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;

/**
 * Idempotently persists one already-validated row into the real target
 * tables, keyed on the natural key documented in RowValidator/
 * ProcessDataImport. `updateOrCreate` on that key means running the same
 * import twice (or retrying a failed one) updates the same rows instead of
 * duplicating them.
 *
 * Runs outside any authenticated HTTP context (queued job), so
 * `company_id` is always passed explicitly rather than relying on
 * BelongsToCompany's auth()-based auto-stamping, which only fires when
 * there's a logged-in user.
 */
class ImportWriter
{
    public function write(string $type, int $companyId, array $data, int $dataImportId, int $lineNumber): void
    {
        match ($type) {
            'produits' => $this->writeProduit($companyId, $data),
            'fournisseurs' => $this->writeFournisseur($companyId, $data),
            'clients' => $this->writeClient($companyId, $data),
            'ventes' => $this->writeVente($companyId, $data),
            'stocks' => $this->writeStock($companyId, $data, $dataImportId, $lineNumber),
            'commandes' => $this->writeCommande($companyId, $data),
            'objectifs' => $this->writeObjectif($companyId, $data, $dataImportId),
            default => throw new \InvalidArgumentException("Type d'import inconnu : {$type}"),
        };
    }

    private function writeProduit(int $companyId, array $d): void
    {
        Product::updateOrCreate(
            ['company_id' => $companyId, 'reference' => $d['reference']],
            [
                'designation' => $d['designation'],
                'gamme' => $d['gamme'],
                'marque' => $d['marque'],
                'unite' => $d['unite'],
                'prix_achat' => $d['prix_achat'],
                'prix_vente' => $d['prix_vente'],
                'supplier_id' => $d['supplier_id'],
                'actif' => $d['actif'],
                'perissable' => $d['perissable'],
                'duree_vie_jours' => $d['duree_vie_jours'],
            ]
        );
    }

    private function writeFournisseur(int $companyId, array $d): void
    {
        Supplier::updateOrCreate(
            ['company_id' => $companyId, 'nom' => $d['nom']],
            [
                'contact' => $d['contact'],
                'delai_annonce_jours' => $d['delai_annonce_jours'],
                'conditions_paiement' => $d['conditions_paiement'],
                'actif' => $d['actif'],
            ]
        );
    }

    private function writeClient(int $companyId, array $d): void
    {
        Customer::updateOrCreate(
            ['company_id' => $companyId, 'nom' => $d['nom']],
            [
                'ville' => $d['ville'],
                'zone' => $d['zone'],
                'adresse' => $d['adresse'],
                'latitude' => $d['latitude'],
                'longitude' => $d['longitude'],
            ]
        );
    }

    private function writeVente(int $companyId, array $d): void
    {
        $sale = $this->firstOrNewByDate(Sale::class, [
            'company_id' => $companyId,
            'product_id' => $d['product_id'],
            'zone' => $d['zone'],
            'canal' => $d['canal'],
        ], 'date_vente', $d['date_vente']);

        $sale->fill([
            'company_id' => $companyId,
            'product_id' => $d['product_id'],
            'zone' => $d['zone'],
            'canal' => $d['canal'],
            'date_vente' => $d['date_vente'],
            'customer_id' => $d['customer_id'],
            'quantite' => $d['quantite'],
            'montant' => $d['montant'],
            'ville' => $d['ville'],
        ])->save();
    }

    private function writeStock(int $companyId, array $d, int $dataImportId, int $lineNumber): void
    {
        StockItem::updateOrCreate(
            [
                'company_id' => $companyId,
                'product_id' => $d['product_id'],
                'storage_zone_id' => $d['storage_zone_id'],
            ],
            [
                'quantite_disponible' => $d['quantite_disponible'],
                'quantite_reservee' => $d['quantite_reservee'],
                'lot' => $d['lot'],
                'dlc' => $d['dlc'],
            ]
        );

        // Traceability: every stock import line also logs the adjustment
        // that produced it. Keyed on the import + line number so re-running
        // the same import updates the same movement instead of duplicating it.
        StockMovement::updateOrCreate(
            [
                'company_id' => $companyId,
                'product_id' => $d['product_id'],
                'motif' => "import#{$dataImportId}:L{$lineNumber}",
            ],
            [
                'type' => MovementType::Ajustement,
                'quantite' => $d['quantite_disponible'],
                'date_mouvement' => now(),
                'source' => 'import',
            ]
        );
    }

    private function writeCommande(int $companyId, array $d): void
    {
        $purchaseOrder = $this->firstOrNewByDate(PurchaseOrder::class, [
            'company_id' => $companyId,
            'supplier_id' => $d['supplier_id'],
        ], 'date_commande', $d['date_commande']);

        $purchaseOrder->fill([
            'company_id' => $companyId,
            'supplier_id' => $d['supplier_id'],
            'date_commande' => $d['date_commande'],
            'date_promise' => $d['date_promise'],
            'statut' => $d['statut'],
        ])->save();

        PurchaseOrderLine::updateOrCreate(
            [
                'company_id' => $companyId,
                'purchase_order_id' => $purchaseOrder->id,
                'product_id' => $d['product_id'],
            ],
            [
                'quantite_commandee' => $d['quantite_commandee'],
            ]
        );
    }

    /**
     * `auteur_id` is resolved from the owning DataImport's `user_id` — a
     * per-row lookup rather than a single resolve-once-per-import call,
     * accepted here since a company's commercial-objectif file is small
     * (a handful of scopes per month, never a bulk product/sale-sized
     * file) and this is the only import type that needs an "auteur" at
     * all, so it isn't worth widening write()'s shared signature for.
     */
    private function writeObjectif(int $companyId, array $d, int $dataImportId): void
    {
        $target = SalesTarget::firstOrNewParCleNaturelle(
            $companyId,
            SalesTargetScope::from($d['portee']),
            $d['portee_reference'],
            $d['periode'],
        );

        $target->fill([
            'company_id' => $companyId,
            'product_id' => $d['product_id'],
            'quantite_cible' => $d['quantite_cible'],
            'montant_cible_dh' => $d['montant_cible_dh'],
            'auteur_id' => DataImport::find($dataImportId)?->user_id,
        ])->save();
    }

    /**
     * `updateOrCreate`'s search array does a plain `where($column, $value)`
     * against a raw string, but Eloquent's `date`/`datetime` casts store a
     * full "Y-m-d H:i:s" value — so matching a natural key that includes a
     * date column via updateOrCreate's raw attributes array never hits an
     * existing row (it always inserts a duplicate). `whereDate()` compares
     * on the SQL DATE() of the column instead, which is format-agnostic.
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $exactAttributes
     */
    private function firstOrNewByDate(string $modelClass, array $exactAttributes, string $dateColumn, string $dateValue): Model
    {
        $query = $modelClass::query();
        foreach ($exactAttributes as $column => $value) {
            $query->where($column, $value);
        }
        $query->whereDate($dateColumn, $dateValue);

        return $query->first() ?? new $modelClass($exactAttributes);
    }
}
