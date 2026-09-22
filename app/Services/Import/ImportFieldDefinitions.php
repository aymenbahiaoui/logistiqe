<?php

namespace App\Services\Import;

/**
 * Central catalogue of the six supported import types and, for each, the
 * list of target fields an uploaded file's columns can be mapped onto.
 *
 * Every field name here matches an exact column on the target Eloquent
 * model (see app/Models/*.php + database/migrations/*), except for the
 * "ref:*" kind fields which are natural-key lookups resolved against an
 * existing row (e.g. "reference_produit" resolves to products.reference
 * for the current company, then becomes a product_id foreign key).
 *
 * "labels_fr"/"labels_en" are the literal synonym lists ColumnMatcher uses
 * to fuzzy-match a source spreadsheet header onto a field: matching is
 * accent/case/plural-tolerant string comparison against these known
 * synonyms, not a general NLP model (see ColumnMatcher::normalize()).
 */
class ImportFieldDefinitions
{
    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function types(): array
    {
        return [
            ['value' => 'produits', 'label' => 'Produits'],
            ['value' => 'ventes', 'label' => 'Ventes'],
            ['value' => 'stocks', 'label' => 'Stocks'],
            ['value' => 'commandes', 'label' => "Commandes d'achat"],
            ['value' => 'fournisseurs', 'label' => 'Fournisseurs'],
            ['value' => 'clients', 'label' => 'Clients'],
            ['value' => 'objectifs', 'label' => 'Objectifs commerciaux'],
        ];
    }

    public static function isValidType(string $type): bool
    {
        return in_array($type, array_column(self::types(), 'value'), true);
    }

    /**
     * @return array<int, array{field: string, label: string, labels_fr: string[], labels_en: string[], required: bool, kind: string}>
     */
    public static function fields(string $type): array
    {
        return match ($type) {
            'produits' => [
                self::f('reference', 'Référence', ['Référence', 'Ref', 'Code produit', 'Code'], ['Reference', 'SKU', 'Product code', 'Code'], true, 'string'),
                self::f('designation', 'Désignation', ['Désignation', 'Libellé', 'Nom du produit', 'Nom'], ['Designation', 'Product name', 'Name', 'Label'], true, 'string'),
                self::f('gamme', 'Gamme', ['Gamme', 'Catégorie'], ['Range', 'Category'], true, 'string'),
                self::f('marque', 'Marque', ['Marque'], ['Brand'], true, 'string'),
                self::f('unite', 'Unité', ['Unité', 'Unite'], ['Unit'], true, 'string'),
                self::f('prix_achat', "Prix d'achat", ["Prix d'achat", 'Prix achat'], ['Purchase price', 'Cost price'], true, 'numeric'),
                self::f('prix_vente', 'Prix de vente', ['Prix de vente', 'Prix vente'], ['Sale price', 'Selling price'], true, 'numeric'),
                self::f('fournisseur', 'Fournisseur', ['Fournisseur'], ['Supplier'], false, 'ref:supplier'),
                self::f('actif', 'Actif', ['Actif'], ['Active'], false, 'boolean'),
                self::f('perissable', 'Périssable', ['Périssable'], ['Perishable'], false, 'boolean'),
                self::f('duree_vie_jours', 'Durée de vie (jours)', ['Durée de vie', 'Duree de vie jours'], ['Shelf life days'], false, 'numeric'),
            ],
            'fournisseurs' => [
                self::f('nom', 'Nom', ['Nom', 'Nom du fournisseur'], ['Name', 'Supplier name'], true, 'string'),
                self::f('contact', 'Contact', ['Contact'], ['Contact'], false, 'string'),
                self::f('delai_annonce_jours', "Délai d'annonce (jours)", ["Délai d'annonce", 'Delai annonce jours'], ['Lead time days'], true, 'numeric'),
                self::f('conditions_paiement', 'Conditions de paiement', ['Conditions de paiement'], ['Payment terms'], false, 'string'),
                self::f('actif', 'Actif', ['Actif'], ['Active'], false, 'boolean'),
            ],
            'clients' => [
                self::f('nom', 'Nom', ['Nom', 'Nom du client'], ['Name', 'Customer name'], true, 'string'),
                self::f('ville', 'Ville', ['Ville'], ['City'], true, 'string'),
                self::f('zone', 'Zone', ['Zone'], ['Zone', 'Region'], true, 'string'),
                self::f('adresse', 'Adresse', ['Adresse'], ['Address'], false, 'string'),
                self::f('latitude', 'Latitude', ['Latitude'], ['Latitude'], false, 'numeric'),
                self::f('longitude', 'Longitude', ['Longitude'], ['Longitude'], false, 'numeric'),
            ],
            'ventes' => [
                self::f('reference_produit', 'Référence produit', ['Référence produit', 'Produit', 'Ref produit'], ['Product reference', 'Product'], true, 'ref:product'),
                self::f('date_vente', 'Date de vente', ['Date de vente', 'Date'], ['Sale date', 'Date'], true, 'date'),
                self::f('client', 'Client', ['Client'], ['Customer'], false, 'ref:customer'),
                self::f('quantite', 'Quantité', ['Quantité', 'Qte', 'Quantite'], ['Quantity', 'Qty'], true, 'numeric'),
                self::f('montant', 'Montant', ['Montant', 'Montant TTC'], ['Amount', 'Total'], true, 'numeric'),
                self::f('ville', 'Ville', ['Ville'], ['City'], true, 'string'),
                self::f('zone', 'Zone', ['Zone'], ['Zone'], true, 'string'),
                self::f('canal', 'Canal', ['Canal', 'Canal de vente'], ['Channel', 'Sales channel'], true, 'string'),
            ],
            'stocks' => [
                self::f('reference_produit', 'Référence produit', ['Référence produit', 'Produit', 'Ref produit'], ['Product reference', 'Product'], true, 'ref:product'),
                self::f('zone_stockage', 'Zone de stockage', ['Zone de stockage', 'Entrepôt', 'Zone'], ['Storage zone', 'Warehouse'], true, 'ref:zone'),
                self::f('quantite_disponible', 'Quantité disponible', ['Quantité disponible', 'Stock disponible'], ['Available quantity', 'Stock'], true, 'numeric'),
                self::f('quantite_reservee', 'Quantité réservée', ['Quantité réservée'], ['Reserved quantity'], false, 'numeric'),
                self::f('lot', 'Lot', ['Lot'], ['Batch', 'Lot'], false, 'string'),
                self::f('dlc', 'DLC', ['DLC', 'Date limite de consommation'], ['Expiry date', 'Best before'], false, 'date'),
            ],
            'commandes' => [
                self::f('fournisseur', 'Fournisseur', ['Fournisseur'], ['Supplier'], true, 'ref:supplier'),
                self::f('reference_produit', 'Référence produit', ['Référence produit', 'Produit', 'Ref produit'], ['Product reference', 'Product'], true, 'ref:product'),
                self::f('date_commande', 'Date de commande', ['Date de commande', 'Date'], ['Order date', 'Date'], true, 'date'),
                self::f('date_promise', 'Date promise', ['Date promise', 'Date de livraison prévue'], ['Promised date'], false, 'date'),
                self::f('quantite_commandee', 'Quantité commandée', ['Quantité commandée', 'Qte commandée'], ['Ordered quantity'], true, 'numeric'),
                self::f('statut', 'Statut', ['Statut'], ['Status'], false, 'string'),
            ],
            'objectifs' => [
                self::f('periode', 'Période (mois)', ['Période', 'Mois', 'Date'], ['Period', 'Month', 'Date'], true, 'date'),
                self::f('portee', 'Portée', ['Portée', 'Niveau'], ['Scope', 'Level'], true, 'string'),
                self::f('portee_reference', 'Référence de la portée', ['Référence de la portée', 'Gamme', 'Marque', 'Produit'], ['Scope reference', 'Range', 'Brand', 'Product'], false, 'string'),
                self::f('quantite_cible', 'Quantité cible', ['Quantité cible', 'Objectif quantité'], ['Target quantity'], false, 'numeric'),
                self::f('montant_cible_dh', 'Montant cible (DH)', ['Montant cible', 'Objectif montant', 'Montant cible DH'], ['Target amount'], false, 'numeric'),
            ],
            default => [],
        };
    }

    /**
     * @param  string[]  $labelsFr
     * @param  string[]  $labelsEn
     * @return array{field: string, label: string, labels_fr: string[], labels_en: string[], required: bool, kind: string}
     */
    private static function f(string $field, string $label, array $labelsFr, array $labelsEn, bool $required, string $kind): array
    {
        return [
            'field' => $field,
            'label' => $label,
            'labels_fr' => $labelsFr,
            'labels_en' => $labelsEn,
            'required' => $required,
            'kind' => $kind,
        ];
    }
}
