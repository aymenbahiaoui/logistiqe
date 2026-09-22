<?php

namespace App\Services\Import;

use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesTargetScope;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StorageZone;
use App\Models\Supplier;
use Carbon\Carbon;
use Throwable;

/**
 * Validates mapped import rows against per-type business rules, without
 * writing anything to the database:
 *  - required fields present
 *  - numeric/date fields actually parse
 *  - foreign natural-key references (supplier/product/customer/zone) exist
 *    for the current company
 *  - duplicate rows within the file, detected via a per-type natural key
 *
 * Natural keys chosen (documented further in ProcessDataImport):
 *  - produits: reference
 *  - fournisseurs / clients: nom
 *  - ventes: reference produit + date de vente + zone + canal
 *  - stocks: reference produit + zone de stockage
 *  - commandes: fournisseur + date de commande + reference produit
 *  - objectifs: période (mois) + portée + référence de portée
 *
 * `run()` streams rows lazily (never materializes the whole file) and
 * optionally invokes `$onRow` for every row as it's processed, so
 * ProcessDataImport can persist valid rows chunk-by-chunk using the exact
 * same validation pass instead of re-implementing it.
 */
class RowValidator
{
    private const MAX_REPORTED_ERRORS = 300;

    /**
     * Preload every natural-key lookup table needed to resolve foreign
     * references, scoped to the given company. These are small master
     * tables (products/suppliers/customers/zones), not the import file
     * itself, so loading them fully is fine.
     *
     * @return array<string, array<string, int>>
     */
    public function buildLookups(int $companyId): array
    {
        return [
            'products' => Product::query()->where('company_id', $companyId)
                ->pluck('id', 'reference')
                ->mapWithKeys(fn ($id, $ref) => [$this->normalizeKey((string) $ref) => $id])
                ->all(),
            'suppliers' => Supplier::query()->where('company_id', $companyId)
                ->pluck('id', 'nom')
                ->mapWithKeys(fn ($id, $nom) => [$this->normalizeKey((string) $nom) => $id])
                ->all(),
            'customers' => Customer::query()->where('company_id', $companyId)
                ->pluck('id', 'nom')
                ->mapWithKeys(fn ($id, $nom) => [$this->normalizeKey((string) $nom) => $id])
                ->all(),
            'zones' => StorageZone::query()->where('company_id', $companyId)
                ->pluck('id', 'nom')
                ->mapWithKeys(fn ($id, $nom) => [$this->normalizeKey((string) $nom) => $id])
                ->all(),
        ];
    }

    /**
     * @param  array<string, int>  $mapping  target field => source column index
     * @param  iterable<int, array<int, mixed>>  $rows  lineNumber => raw cells
     * @param  array<string, array<string, int>>  $lookups  see buildLookups()
     * @param  (callable(int, array): void)|null  $onRow  invoked with (lineNumber, result) for every row
     * @return array{type: string, total: int, valides: int, rejetees: int, doublons: int, erreurs: array<int, array{ligne: int, raison: string}>, erreurs_tronquees: bool}
     */
    public function run(string $type, array $mapping, iterable $rows, array $lookups, ?callable $onRow = null): array
    {
        $total = 0;
        $valides = 0;
        $rejetees = 0;
        $doublons = 0;
        $erreurs = [];
        $seen = [];

        foreach ($rows as $lineNumber => $cells) {
            $total++;

            $data = [];
            foreach ($mapping as $field => $columnIndex) {
                $data[$field] = $cells[$columnIndex] ?? null;
            }

            $result = $this->validateMappedRow($type, $data, $lookups);
            $isDuplicate = false;

            if ($result['errors'] === []) {
                if ($result['key'] !== null) {
                    if (isset($seen[$result['key']])) {
                        $isDuplicate = true;
                        $doublons++;
                    } else {
                        $seen[$result['key']] = true;
                    }
                }
                $valides++;
            } else {
                $rejetees++;
                foreach ($result['errors'] as $error) {
                    if (count($erreurs) < self::MAX_REPORTED_ERRORS) {
                        $erreurs[] = ['ligne' => $lineNumber, 'raison' => $error];
                    }
                }
            }

            if ($onRow !== null) {
                $onRow($lineNumber, [...$result, 'duplicate' => $isDuplicate]);
            }
        }

        return [
            'type' => $type,
            'total' => $total,
            'valides' => $valides,
            'rejetees' => $rejetees,
            'doublons' => $doublons,
            'erreurs' => $erreurs,
            'erreurs_tronquees' => $rejetees > 0 && count($erreurs) >= self::MAX_REPORTED_ERRORS,
        ];
    }

    /**
     * @param  array<string, mixed>  $data  field => raw cell value
     * @param  array<string, array<string, int>>  $lookups
     * @return array{errors: string[], key: string|null, data: array<string, mixed>}
     */
    public function validateMappedRow(string $type, array $data, array $lookups): array
    {
        return match ($type) {
            'produits' => $this->validateProduit($data, $lookups),
            'fournisseurs' => $this->validateFournisseur($data),
            'clients' => $this->validateClient($data),
            'ventes' => $this->validateVente($data, $lookups),
            'stocks' => $this->validateStock($data, $lookups),
            'commandes' => $this->validateCommande($data, $lookups),
            'objectifs' => $this->validateObjectif($data, $lookups),
            default => ['errors' => ["Type d'import inconnu : {$type}"], 'key' => null, 'data' => []],
        };
    }

    private function validateProduit(array $d, array $lookups): array
    {
        $errors = [];
        $reference = $this->str($d['reference'] ?? null);
        $designation = $this->str($d['designation'] ?? null);
        $gamme = $this->str($d['gamme'] ?? null);
        $marque = $this->str($d['marque'] ?? null);
        $unite = $this->str($d['unite'] ?? null);
        $prixAchat = $this->parseNumeric($d['prix_achat'] ?? null);
        $prixVente = $this->parseNumeric($d['prix_vente'] ?? null);

        if ($reference === null) {
            $errors[] = 'la référence produit est manquante';
        }
        if ($designation === null) {
            $errors[] = 'la désignation est manquante';
        }
        if ($gamme === null) {
            $errors[] = 'la gamme est manquante';
        }
        if ($marque === null) {
            $errors[] = 'la marque est manquante';
        }
        if ($unite === null) {
            $errors[] = "l'unité est manquante";
        }
        if ($prixAchat === null) {
            $errors[] = "le prix d'achat '".($d['prix_achat'] ?? '')."' est invalide";
        }
        if ($prixVente === null) {
            $errors[] = "le prix de vente '".($d['prix_vente'] ?? '')."' est invalide";
        }

        $supplierId = null;
        $fournisseur = $this->str($d['fournisseur'] ?? null);
        if ($fournisseur !== null) {
            $supplierId = $lookups['suppliers'][$this->normalizeKey($fournisseur)] ?? null;
            if ($supplierId === null) {
                $errors[] = "le fournisseur '{$fournisseur}' n'existe pas";
            }
        }

        return [
            'errors' => $errors,
            'key' => $reference !== null ? $this->normalizeKey($reference) : null,
            'data' => [
                'reference' => $reference,
                'designation' => $designation,
                'gamme' => $gamme,
                'marque' => $marque,
                'unite' => $unite,
                'prix_achat' => $prixAchat,
                'prix_vente' => $prixVente,
                'supplier_id' => $supplierId,
                'actif' => $this->parseBoolean($d['actif'] ?? null, true),
                'perissable' => $this->parseBoolean($d['perissable'] ?? null, false),
                'duree_vie_jours' => $this->parseInt($d['duree_vie_jours'] ?? null),
            ],
        ];
    }

    private function validateFournisseur(array $d): array
    {
        $errors = [];
        $nom = $this->str($d['nom'] ?? null);
        $delai = $this->parseInt($d['delai_annonce_jours'] ?? null);

        if ($nom === null) {
            $errors[] = 'le nom du fournisseur est manquant';
        }
        if ($delai === null) {
            $errors[] = "le délai d'annonce '".($d['delai_annonce_jours'] ?? '')."' est invalide";
        }

        return [
            'errors' => $errors,
            'key' => $nom !== null ? $this->normalizeKey($nom) : null,
            'data' => [
                'nom' => $nom,
                'contact' => $this->str($d['contact'] ?? null),
                'delai_annonce_jours' => $delai,
                'conditions_paiement' => $this->str($d['conditions_paiement'] ?? null),
                'actif' => $this->parseBoolean($d['actif'] ?? null, true),
            ],
        ];
    }

    private function validateClient(array $d): array
    {
        $errors = [];
        $nom = $this->str($d['nom'] ?? null);
        $ville = $this->str($d['ville'] ?? null);
        $zone = $this->str($d['zone'] ?? null);

        if ($nom === null) {
            $errors[] = 'le nom du client est manquant';
        }
        if ($ville === null) {
            $errors[] = 'la ville est manquante';
        }
        if ($zone === null) {
            $errors[] = 'la zone est manquante';
        }

        return [
            'errors' => $errors,
            'key' => $nom !== null ? $this->normalizeKey($nom) : null,
            'data' => [
                'nom' => $nom,
                'ville' => $ville,
                'zone' => $zone,
                'adresse' => $this->str($d['adresse'] ?? null),
                'latitude' => $this->parseNumeric($d['latitude'] ?? null),
                'longitude' => $this->parseNumeric($d['longitude'] ?? null),
            ],
        ];
    }

    private function validateVente(array $d, array $lookups): array
    {
        $errors = [];
        $refProduit = $this->str($d['reference_produit'] ?? null);
        $productId = null;
        if ($refProduit === null) {
            $errors[] = 'la référence produit est manquante';
        } else {
            $productId = $lookups['products'][$this->normalizeKey($refProduit)] ?? null;
            if ($productId === null) {
                $errors[] = "le produit '{$refProduit}' n'existe pas";
            }
        }

        $dateVente = $this->parseDate($d['date_vente'] ?? null);
        if ($dateVente === null) {
            $errors[] = "la date de vente '".($d['date_vente'] ?? '')."' est invalide";
        }

        $customerId = null;
        $client = $this->str($d['client'] ?? null);
        if ($client !== null) {
            $customerId = $lookups['customers'][$this->normalizeKey($client)] ?? null;
            if ($customerId === null) {
                $errors[] = "le client '{$client}' n'existe pas";
            }
        }

        $quantite = $this->parseNumeric($d['quantite'] ?? null);
        if ($quantite === null || $quantite <= 0) {
            $errors[] = "la quantité '".($d['quantite'] ?? '')."' est invalide";
        }

        $montant = $this->parseNumeric($d['montant'] ?? null);
        if ($montant === null || $montant < 0) {
            $errors[] = "le montant '".($d['montant'] ?? '')."' est invalide";
        }

        $ville = $this->str($d['ville'] ?? null);
        $zone = $this->str($d['zone'] ?? null);
        $canal = $this->str($d['canal'] ?? null);
        if ($ville === null) {
            $errors[] = 'la ville est manquante';
        }
        if ($zone === null) {
            $errors[] = 'la zone est manquante';
        }
        if ($canal === null) {
            $errors[] = 'le canal de vente est manquant';
        }

        $key = null;
        if ($refProduit !== null && $dateVente !== null && $zone !== null && $canal !== null) {
            $key = implode('|', [$this->normalizeKey($refProduit), $dateVente, $this->normalizeKey($zone), $this->normalizeKey($canal)]);
        }

        return [
            'errors' => $errors,
            'key' => $key,
            'data' => [
                'product_id' => $productId,
                'customer_id' => $customerId,
                'date_vente' => $dateVente,
                'quantite' => $quantite,
                'montant' => $montant,
                'ville' => $ville,
                'zone' => $zone,
                'canal' => $canal,
            ],
        ];
    }

    private function validateStock(array $d, array $lookups): array
    {
        $errors = [];
        $refProduit = $this->str($d['reference_produit'] ?? null);
        $productId = null;
        if ($refProduit === null) {
            $errors[] = 'la référence produit est manquante';
        } else {
            $productId = $lookups['products'][$this->normalizeKey($refProduit)] ?? null;
            if ($productId === null) {
                $errors[] = "le produit '{$refProduit}' n'existe pas";
            }
        }

        $zoneNom = $this->str($d['zone_stockage'] ?? null);
        $zoneId = null;
        if ($zoneNom === null) {
            $errors[] = 'la zone de stockage est manquante';
        } else {
            $zoneId = $lookups['zones'][$this->normalizeKey($zoneNom)] ?? null;
            if ($zoneId === null) {
                $errors[] = "la zone de stockage '{$zoneNom}' n'existe pas";
            }
        }

        $qteDisponible = $this->parseNumeric($d['quantite_disponible'] ?? null);
        if ($qteDisponible === null || $qteDisponible < 0) {
            $errors[] = "la quantité disponible '".($d['quantite_disponible'] ?? '')."' est invalide";
        }

        $qteReservee = $this->parseNumeric($d['quantite_reservee'] ?? null) ?? 0;

        $dlc = null;
        if ($this->str($d['dlc'] ?? null) !== null) {
            $dlc = $this->parseDate($d['dlc']);
            if ($dlc === null) {
                $errors[] = "la DLC '".$d['dlc']."' est invalide";
            }
        }

        return [
            'errors' => $errors,
            'key' => ($refProduit !== null && $zoneNom !== null) ? $this->normalizeKey($refProduit).'|'.$this->normalizeKey($zoneNom) : null,
            'data' => [
                'product_id' => $productId,
                'storage_zone_id' => $zoneId,
                'quantite_disponible' => $qteDisponible,
                'quantite_reservee' => $qteReservee,
                'lot' => $this->str($d['lot'] ?? null),
                'dlc' => $dlc,
            ],
        ];
    }

    private function validateCommande(array $d, array $lookups): array
    {
        $errors = [];
        $fournisseur = $this->str($d['fournisseur'] ?? null);
        $supplierId = null;
        if ($fournisseur === null) {
            $errors[] = 'le fournisseur est manquant';
        } else {
            $supplierId = $lookups['suppliers'][$this->normalizeKey($fournisseur)] ?? null;
            if ($supplierId === null) {
                $errors[] = "le fournisseur '{$fournisseur}' n'existe pas";
            }
        }

        $refProduit = $this->str($d['reference_produit'] ?? null);
        $productId = null;
        if ($refProduit === null) {
            $errors[] = 'la référence produit est manquante';
        } else {
            $productId = $lookups['products'][$this->normalizeKey($refProduit)] ?? null;
            if ($productId === null) {
                $errors[] = "le produit '{$refProduit}' n'existe pas";
            }
        }

        $dateCommande = $this->parseDate($d['date_commande'] ?? null);
        if ($dateCommande === null) {
            $errors[] = "la date de commande '".($d['date_commande'] ?? '')."' est invalide";
        }

        $datePromise = null;
        if ($this->str($d['date_promise'] ?? null) !== null) {
            $datePromise = $this->parseDate($d['date_promise']);
            if ($datePromise === null) {
                $errors[] = "la date promise '".$d['date_promise']."' est invalide";
            }
        }

        $qte = $this->parseNumeric($d['quantite_commandee'] ?? null);
        if ($qte === null || $qte <= 0) {
            $errors[] = "la quantité commandée '".($d['quantite_commandee'] ?? '')."' est invalide";
        }

        $statutRaw = $this->str($d['statut'] ?? null);
        $statut = PurchaseOrderStatus::Brouillon->value;
        if ($statutRaw !== null) {
            $match = PurchaseOrderStatus::tryFrom($this->normalizeKey($statutRaw));
            if ($match === null) {
                $errors[] = "le statut '{$statutRaw}' est invalide";
            } else {
                $statut = $match->value;
            }
        }

        $key = null;
        if ($fournisseur !== null && $dateCommande !== null && $refProduit !== null) {
            $key = implode('|', [$this->normalizeKey($fournisseur), $dateCommande, $this->normalizeKey($refProduit)]);
        }

        return [
            'errors' => $errors,
            'key' => $key,
            'data' => [
                'supplier_id' => $supplierId,
                'product_id' => $productId,
                'date_commande' => $dateCommande,
                'date_promise' => $datePromise,
                'quantite_commandee' => $qte,
                'statut' => $statut,
            ],
        ];
    }

    /**
     * Natural key: période (normalized to the 1st of its month — a target
     * is monthly) + portée + référence de portée. `portee_reference` is
     * never null in the written data (see App\Models\SalesTarget's
     * migration docblock): 'global' for portee = global, otherwise the
     * gamme/marque string or the resolved product id as a string.
     */
    private function validateObjectif(array $d, array $lookups): array
    {
        $errors = [];

        $periodeRaw = $this->parseDate($d['periode'] ?? null);
        $periode = $periodeRaw !== null ? Carbon::parse($periodeRaw)->startOfMonth()->format('Y-m-d') : null;
        if ($periode === null) {
            $errors[] = "la période '".($d['periode'] ?? '')."' est invalide";
        }

        $porteeRaw = $this->str($d['portee'] ?? null);
        $portee = null;
        if ($porteeRaw === null) {
            $errors[] = 'la portée est manquante';
        } else {
            $portee = SalesTargetScope::tryFrom($this->normalizeKey($porteeRaw));
            if ($portee === null) {
                $errors[] = "la portée '{$porteeRaw}' est invalide (attendu : global, gamme, marque ou produit)";
            }
        }

        $porteeReferenceRaw = $this->str($d['portee_reference'] ?? null);
        $porteeReference = null;
        $productId = null;

        if ($portee === SalesTargetScope::Global) {
            $porteeReference = 'global';
        } elseif ($portee !== null) {
            if ($porteeReferenceRaw === null) {
                $errors[] = "la référence de la portée est manquante pour une portée '{$portee->value}'";
            } elseif ($portee === SalesTargetScope::Produit) {
                $productId = $lookups['products'][$this->normalizeKey($porteeReferenceRaw)] ?? null;
                if ($productId === null) {
                    $errors[] = "le produit '{$porteeReferenceRaw}' n'existe pas";
                } else {
                    $porteeReference = (string) $productId;
                }
            } else {
                $porteeReference = $porteeReferenceRaw;
            }
        }

        $quantiteCible = $this->parseNumeric($d['quantite_cible'] ?? null);
        $montantCible = $this->parseNumeric($d['montant_cible_dh'] ?? null);

        if ($quantiteCible === null && $montantCible === null) {
            $errors[] = 'au moins une quantité cible ou un montant cible doit être renseigné';
        }

        $key = ($periode !== null && $portee !== null && $porteeReference !== null)
            ? implode('|', [$periode, $portee->value, $this->normalizeKey($porteeReference)])
            : null;

        return [
            'errors' => $errors,
            'key' => $key,
            'data' => [
                'periode' => $periode,
                'portee' => $portee?->value,
                'portee_reference' => $porteeReference,
                'product_id' => $productId,
                'quantite_cible' => $quantiteCible,
                'montant_cible_dh' => $montantCible,
            ],
        ];
    }

    private function normalizeKey(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    private function str(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $s = trim((string) $raw);

        return $s === '' ? null : $s;
    }

    private function parseNumeric(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        $s = trim((string) $raw);
        $s = str_replace([' ', "\u{00A0}"], '', $s);

        if (str_contains($s, ',') && str_contains($s, '.')) {
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        }

        return is_numeric($s) ? (float) $s : null;
    }

    private function parseInt(mixed $raw): ?int
    {
        $value = $this->parseNumeric($raw);

        return $value === null ? null : (int) round($value);
    }

    private function parseBoolean(mixed $raw, bool $default): bool
    {
        if ($raw === null || $raw === '') {
            return $default;
        }
        $s = mb_strtolower(trim((string) $raw));

        return in_array($s, ['1', 'oui', 'yes', 'true', 'vrai', 'x'], true);
    }

    private function parseDate(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        $s = trim((string) $raw);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            $date = \DateTime::createFromFormat('!'.$format, $s);
            if ($date instanceof \DateTime) {
                return $date->format('Y-m-d');
            }
        }

        try {
            return Carbon::parse($s)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }
}
