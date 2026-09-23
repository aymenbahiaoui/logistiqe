<?php

namespace Database\Seeders;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Enums\DeliveryLineStatus;
use App\Enums\DeliveryStatus;
use App\Enums\DlcEscalationLevel;
use App\Enums\MovementType;
use App\Enums\Plan;
use App\Enums\PurchaseOrderStatus;
use App\Enums\Role;
use App\Enums\SalesTargetScope;
use App\Enums\StockClassificationStatus;
use App\Enums\StorageZoneType;
use App\Models\Alert;
use App\Models\AlertHistoryEntry;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\Customer;
use App\Models\DataImport;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\DlcLossHistoryEntry;
use App\Models\DlcRiskAssessment;
use App\Models\FifoViolation;
use App\Models\Forecast;
use App\Models\ForecastSnapshot;
use App\Models\ImportColumnMapping;
use App\Models\NarrativeUsageLog;
use App\Models\PickingSession;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\RoiGain;
use App\Models\Sale;
use App\Models\SalesTarget;
use App\Models\StockClassification;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\StorageZone;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\ForecastGapAlertGenerator;
use App\Services\Logistics\Confidence;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for a fictional Moroccan TPE/PME logistics distributor
 * ("Atlas Distribution"), scoped entirely to one Company. Meant for local
 * development / `php artisan migrate:fresh --seed`, not for production.
 */
class DemoMoroccanSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $company = Company::create([
                'name' => 'Atlas Distribution',
                'plan' => Plan::Business->value,
            ]);

            $owner = User::create([
                'name' => 'Amine El Idrissi',
                'email' => 'admin@atlas-distribution.ma',
                'password' => Hash::make('Demo@2026'),
                'company_id' => $company->id,
                'role' => Role::Owner->value,
                'email_verified_at' => now(),
            ]);

            $this->command?->info('Demo login: admin@atlas-distribution.ma / Demo@2026');

            // --- Suppliers -------------------------------------------------
            $suppliers = Supplier::factory(8)->create(['company_id' => $company->id]);

            // --- Products (~120 across a few gammes/marques) ----------------
            $products = Product::factory(120)->create(['company_id' => $company->id]);
            $supplierIds = $suppliers->pluck('id')->all();
            $products->each(function (Product $product) use ($supplierIds) {
                $product->update([
                    'supplier_id' => fake()->boolean(85) ? fake()->randomElement($supplierIds) : null,
                ]);
            });

            // --- Storage zones (one of each type at least) ------------------
            $zones = collect();
            foreach (StorageZoneType::cases() as $type) {
                $zones->push(StorageZone::factory()->create([
                    'company_id' => $company->id,
                    'type' => $type,
                ]));
            }
            $zones->push(StorageZone::factory()->create(['company_id' => $company->id, 'type' => StorageZoneType::Picking]));
            $zones->push(StorageZone::factory()->create(['company_id' => $company->id, 'type' => StorageZoneType::Reserve]));
            $zonesByType = $zones->groupBy(fn (StorageZone $z) => $z->type->value);

            // --- Vehicles ----------------------------------------------------
            // cout_par_km_dh is set here (Phase 2 §4): without it, every
            // delivery's estimated cost stays "non disponible" in this demo
            // — a real, plausible TPE/PME per-km rate by vehicle type.
            $vehicles = Vehicle::factory(5)->create(['company_id' => $company->id])
                ->each(fn (Vehicle $v) => $v->update(['cout_par_km_dh' => fake()->randomFloat(2, 2.5, 6.0)]));

            // --- Customers spread across Moroccan cities ---------------------
            $customers = Customer::factory(40)->create(['company_id' => $company->id]);

            $today = Carbon::today();

            // --- Geographic story (Prompt 21 §6) ------------------------------
            // Overrides a subset of the 40 customers' ville/zone so the real
            // ZoneAnalyzer has a genuine, legible story to find — never a
            // hardcoded text insight. `zone` (a quartier, e.g. "Maarif" — see
            // CustomerFactory::VILLES_ZONES) is deliberately cleared to null
            // for every curated customer below: App\Services\Geographie\
            // ZoneNormalizer's resolution rule falls back to `ville` when
            // `zone` is blank, and a CITY-level story ("Casablanca dominante")
            // needs city-level buckets, not one bucket per neighbourhood — a
            // realistic simplification (many TPE/PME capture the city but not
            // always the exact quartier), not a change to the resolution rule
            // itself. The remaining ~13 customers keep CustomerFactory's own
            // quartier-level ville/zone untouched, so the analysis also shows
            // it handles a mix of granularities gracefully.
            $customersMelanges = $customers->shuffle();
            $customersCasablanca = $customersMelanges->slice(0, 13)->values();
            $customersTanger = $customersMelanges->slice(13, 6)->values();
            $customersFes = $customersMelanges->slice(19, 3)->values();
            $customersSansZone = $customersMelanges->slice(22, 3)->values();
            // Same real city as $customersCasablanca, deliberately spelled
            // inconsistently — proves ZoneNormalizer folds "Casa" into the
            // same "Casablanca" bucket rather than fragmenting it.
            $customersCasaVariante = $customersMelanges->slice(25, 2)->values();

            foreach ($customersCasablanca as $c) {
                $c->update(['ville' => 'Casablanca', 'zone' => '']);
            }
            foreach ($customersTanger as $c) {
                $c->update(['ville' => 'Tanger', 'zone' => '']);
            }
            foreach ($customersFes as $c) {
                $c->update(['ville' => 'Fès', 'zone' => '']);
            }
            foreach ($customersSansZone as $c) {
                $c->update(['ville' => '', 'zone' => '']);
            }
            foreach ($customersCasaVariante as $c) {
                $c->update(['ville' => 'Casa', 'zone' => '']);
            }

            $customersCasablancaToutesGraphies = $customersCasablanca->concat($customersCasaVariante);
            $idsFesGeo = $customersFes->pluck('id');
            $autresClients = $customers->reject(fn (Customer $c): bool => $customersCasablancaToutesGraphies
                ->concat($customersTanger)->concat($customersFes)->concat($customersSansZone)
                ->pluck('id')->contains($c->id));

            // Casablanca: dominant throughout, but its pick-weight drops in
            // the last 30 days (léger recul récent) — the same "narrow recent
            // window" technique already used for $produitEnDeclin/$debutDeclin
            // above, applied to a customer pool instead of a product pool.
            $debutReculCasablanca = $today->copy()->subDays(30);
            // Tanger: modest at first, then clearly ramps up over the last 45
            // days (forte croissance récente).
            $debutCroissanceTanger = $today->copy()->subDays(45);

            // --- 6 months of sales history -----------------------------------
            $start = $today->copy()->subMonths(6)->startOfDay();
            $canaux = ['Vente directe', 'Téléphone', 'Application mobile', 'Grossiste', 'En ligne'];
            $activeProducts = $products->filter(fn (Product $p) => $p->actif)->values();

            // Deliberately-seeded decline scenario (Prompt 19 §7): one
            // product sells normally for most of the 6-month history, then
            // sales sharply thin out over its last 5 weeks — a REAL pattern
            // baked into the generated Sale rows, not a fabricated number.
            // This gives both UnderperformanceDetector (forecast:run) and
            // forecast:backtest's évaluated écart a genuine signal to find
            // for this product, so the demo's "gamme en baisse" story is
            // backed by an actually-computed alert rather than the
            // previously-hardcoded 'anomalie_ventes' text below.
            $produitEnDeclin = $activeProducts->random();
            $debutDeclin = $today->copy()->subDays(35);

            /** @var array<int, array<string, float>> $monthlyProductSales */
            $monthlyProductSales = [];

            for ($date = $start->copy(); $date->lte($today); $date->addDay()) {
                $dow = $date->dayOfWeekIso; // 1 = Monday ... 7 = Sunday
                $base = match (true) {
                    $dow === 7 => random_int(0, 3),  // quiet Sunday
                    $dow === 6 => random_int(2, 6),  // moderate Saturday
                    default => random_int(3, 9),
                };

                $monthsAgo = min($today->diffInMonths($date), 5);
                $growth = 1 + (5 - $monthsAgo) * 0.06; // slight recent-months growth trend
                $numSales = (int) round($base * $growth);

                $enDeclin = $date->greaterThanOrEqualTo($debutDeclin);
                $poolDuJour = $enDeclin
                    ? $activeProducts->reject(fn (Product $p): bool => $p->id === $produitEnDeclin->id)
                        ->when(fake()->boolean(8), fn ($pool) => $pool->push($produitEnDeclin))
                    : $activeProducts;

                // Weighted customer pool for THIS day (Prompt 21 §6): a flat
                // array with each curated group repeated according to its
                // current weight — Casablanca dominant but tapering off in
                // its last 30 days, Tanger light at first then ramping up in
                // its last 45, Fès/sans-zone/autres at a flat baseline
                // weight throughout. Rebuilt once per day (weights only
                // depend on $date), not once per sale.
                $poidsCasablancaAujourdhui = $date->greaterThanOrEqualTo($debutReculCasablanca) ? 2 : 6;
                $poidsTangerAujourdhui = $date->greaterThanOrEqualTo($debutCroissanceTanger) ? 5 : 1;

                $poolClientsAujourdhui = [];
                foreach ($customersCasablancaToutesGraphies as $c) {
                    for ($w = 0; $w < $poidsCasablancaAujourdhui; $w++) {
                        $poolClientsAujourdhui[] = $c;
                    }
                }
                foreach ($customersTanger as $c) {
                    for ($w = 0; $w < $poidsTangerAujourdhui; $w++) {
                        $poolClientsAujourdhui[] = $c;
                    }
                }
                foreach ($customersFes as $c) {
                    $poolClientsAujourdhui[] = $c; // rare on purpose: peu de clients
                }
                foreach ($customersSansZone as $c) {
                    $poolClientsAujourdhui[] = $c;
                }
                foreach ($autresClients as $c) {
                    for ($w = 0; $w < 3; $w++) {
                        $poolClientsAujourdhui[] = $c;
                    }
                }

                for ($i = 0; $i < $numSales; $i++) {
                    /** @var Product $product */
                    $product = $poolDuJour->isEmpty() ? $activeProducts->random() : $poolDuJour->random();
                    /** @var Customer $customer */
                    $customer = $poolClientsAujourdhui[array_rand($poolClientsAujourdhui)];

                    $isBulky = in_array($product->unite, ['kg', 'L'], true);
                    $quantite = $isBulky
                        ? round(fake()->randomFloat(3, 0.5, 15), 3)
                        : (float) random_int(1, 20);

                    // Fès (Prompt 21 §6): peu de clients, mais un panier
                    // nettement au-dessus de la moyenne — "peu de clients"
                    // vient du poids de pool ci-dessus (rare), "bon panier
                    // moyen" vient de ce multiplicateur.
                    if ($idsFesGeo->contains($customer->id)) {
                        $quantite = round($quantite * fake()->randomFloat(2, 2.0, 3.0), 3);
                    }

                    $variation = fake()->randomFloat(2, 0.9, 1.1);
                    $montant = round($quantite * (float) $product->prix_vente * $variation, 2);

                    Sale::create([
                        'company_id' => $company->id,
                        'date_vente' => $date->toDateString(),
                        'product_id' => $product->id,
                        'customer_id' => $customer->id,
                        'quantite' => $quantite,
                        'montant' => $montant,
                        'ville' => $customer->ville,
                        'zone' => $customer->zone,
                        'canal' => fake()->randomElement($canaux),
                    ]);

                    $monthKey = $date->format('Y-m');
                    $monthlyProductSales[$product->id][$monthKey] = ($monthlyProductSales[$product->id][$monthKey] ?? 0) + $quantite;
                }
            }

            // --- Stock movements + stock items, consistent with sales --------
            $pickingReserveZones = ($zonesByType[StorageZoneType::Picking->value] ?? collect())
                ->concat($zonesByType[StorageZoneType::Reserve->value] ?? collect())
                ->values();
            $fallbackZones = $pickingReserveZones->isEmpty() ? $zones : $pickingReserveZones;

            foreach ($products as $product) {
                $salesByMonth = $monthlyProductSales[$product->id] ?? [];
                $totalEntree = 0.0;
                $totalSortie = 0.0;

                if (empty($salesByMonth)) {
                    // Slow-moving product: a single initial stock reception.
                    $qty = fake()->randomFloat(3, 20, 200);
                    StockMovement::create([
                        'company_id' => $company->id,
                        'product_id' => $product->id,
                        'type' => MovementType::Entree,
                        'quantite' => $qty,
                        'motif' => 'Stock initial',
                        'date_mouvement' => $start->copy()->setTime(9, 0),
                        'source' => 'Ouverture du compte',
                    ]);
                    $totalEntree += $qty;
                } else {
                    foreach ($salesByMonth as $monthKey => $qtySold) {
                        $entreeQty = round($qtySold * fake()->randomFloat(2, 1.1, 1.4), 3);
                        $monthStart = Carbon::parse($monthKey.'-01');
                        $monthEnd = $monthStart->copy()->endOfMonth();

                        StockMovement::create([
                            'company_id' => $company->id,
                            'product_id' => $product->id,
                            'type' => MovementType::Entree,
                            'quantite' => $entreeQty,
                            'motif' => 'Réception fournisseur',
                            'date_mouvement' => $monthStart->copy()->setTime(9, 0),
                            'source' => null,
                        ]);

                        StockMovement::create([
                            'company_id' => $company->id,
                            'product_id' => $product->id,
                            'type' => MovementType::Sortie,
                            'quantite' => $qtySold,
                            'motif' => 'Ventes agrégées du mois',
                            'date_mouvement' => $monthEnd->copy()->setTime(18, 0),
                            'source' => null,
                        ]);

                        $totalEntree += $entreeQty;
                        $totalSortie += $qtySold;
                    }
                }

                $remaining = max(round($totalEntree - $totalSortie, 3), 5.0);
                $zoneCandidates = $fallbackZones->isEmpty() ? $zones : $fallbackZones;

                $dlc = null;
                $lot = null;
                if ($product->perissable) {
                    $lot = strtoupper(fake()->bothify('LOT-#####'));
                    $dlc = $today->copy()->addDays((int) ($product->duree_vie_jours ?? 30));
                }

                if ($remaining > 20 && fake()->boolean(40) && $zoneCandidates->count() > 1) {
                    $split = round($remaining * fake()->randomFloat(2, 0.3, 0.6), 3);
                    $zonePair = $zoneCandidates->random(min(2, $zoneCandidates->count()));
                    $zonePair = $zonePair instanceof \Illuminate\Support\Collection ? $zonePair->values() : collect([$zonePair]);

                    StockItem::create([
                        'company_id' => $company->id,
                        'product_id' => $product->id,
                        'storage_zone_id' => $zonePair->get(0, $zoneCandidates->first())->id,
                        'quantite_disponible' => round($remaining - $split, 3),
                        'quantite_reservee' => round(min(5, $remaining - $split) * 0.1, 3),
                        'lot' => $lot,
                        'dlc' => $dlc,
                    ]);
                    StockItem::create([
                        'company_id' => $company->id,
                        'product_id' => $product->id,
                        'storage_zone_id' => $zonePair->get(1, $zoneCandidates->last())->id,
                        'quantite_disponible' => $split,
                        'quantite_reservee' => round(min(5, $split) * 0.1, 3),
                        'lot' => $lot,
                        'dlc' => $dlc,
                    ]);
                } else {
                    StockItem::create([
                        'company_id' => $company->id,
                        'product_id' => $product->id,
                        'storage_zone_id' => $zoneCandidates->random()->id,
                        'quantite_disponible' => $remaining,
                        'quantite_reservee' => round(min(5, $remaining) * 0.1, 3),
                        'lot' => $lot,
                        'dlc' => $dlc,
                    ]);
                }
            }

            // --- Purchase orders + lines, various statuses --------------------
            $purchaseOrders = collect();
            for ($i = 0; $i < 15; $i++) {
                /** @var Supplier $supplier */
                $supplier = $suppliers->random();
                $statut = fake()->randomElement(PurchaseOrderStatus::cases());
                $dateCommande = fake()->dateTimeBetween('-3 months', 'now');
                $datePromise = (clone $dateCommande)->modify('+'.random_int(3, 21).' days');
                $dateReceptionReelle = in_array($statut, [PurchaseOrderStatus::Recue, PurchaseOrderStatus::PartiellementRecue], true)
                    ? (clone $datePromise)->modify(fake()->randomElement(['-2 days', '+0 days', '+3 days', '+7 days']))
                    : null;

                $po = PurchaseOrder::create([
                    'company_id' => $company->id,
                    'supplier_id' => $supplier->id,
                    'date_commande' => $dateCommande,
                    'date_promise' => $datePromise,
                    'date_reception_reelle' => $dateReceptionReelle,
                    'statut' => $statut,
                ]);
                $purchaseOrders->push($po);

                $lineCount = random_int(1, 4);
                for ($l = 0; $l < $lineCount; $l++) {
                    $product = $products->random();
                    $commandee = fake()->randomFloat(3, 20, 500);
                    $recue = match ($statut) {
                        PurchaseOrderStatus::Brouillon, PurchaseOrderStatus::Envoyee, PurchaseOrderStatus::Confirmee, PurchaseOrderStatus::Annulee => 0,
                        PurchaseOrderStatus::PartiellementRecue => round($commandee * fake()->randomFloat(2, 0.2, 0.8), 3),
                        PurchaseOrderStatus::Recue => $commandee,
                    };

                    PurchaseOrderLine::create([
                        'company_id' => $company->id,
                        'purchase_order_id' => $po->id,
                        'product_id' => $product->id,
                        'quantite_commandee' => $commandee,
                        'quantite_recue' => $recue,
                    ]);
                }
            }

            // --- Deliveries + lines --------------------------------------------
            $expeditionZone = $zonesByType[StorageZoneType::Expedition->value]->first() ?? $zones->random();
            $deliveries = collect();
            for ($i = 0; $i < 10; $i++) {
                /** @var Vehicle $vehicle */
                $vehicle = $vehicles->random();
                $statut = fake()->randomElement(DeliveryStatus::cases());
                $dateLivraison = fake()->dateTimeBetween('-1 month', '+2 weeks');

                $delivery = Delivery::create([
                    'company_id' => $company->id,
                    'vehicle_id' => $vehicle->id,
                    'storage_zone_id' => $expeditionZone->id,
                    'date_livraison' => $dateLivraison,
                    'ordre_tournee' => random_int(1, 5),
                    'statut' => $statut,
                ]);
                $deliveries->push($delivery);

                $lineCount = random_int(2, 5);
                for ($l = 1; $l <= $lineCount; $l++) {
                    /** @var Customer $customer */
                    $customer = $customers->random();
                    $sale = Sale::where('customer_id', $customer->id)->inRandomOrder()->first();
                    $ligneStatut = fake()->randomElement(DeliveryLineStatus::cases());

                    DeliveryLine::create([
                        'company_id' => $company->id,
                        'delivery_id' => $delivery->id,
                        'customer_id' => $customer->id,
                        'sale_id' => $sale?->id,
                        'ordre' => $l,
                        'statut' => $ligneStatut,
                        'motif' => $ligneStatut->motifRequis() ? fake()->sentence() : null,
                    ]);
                }
            }

            // --- Picking sessions (Phase 2 §3) ---------------------------------
            // A handful of already-completed preparation runs across the
            // deliveries just seeded, so App\Services\Entrepot\
            // PickingStatsService's "KPI entrepôt" card (ZonesStockage.jsx),
            // its slowest-zone "signal de réimplantation", and the ROI
            // "Entrepôt" domain (RoiSummaryService::kpiEntrepot) have real
            // data in this demo instead of sitting on "non disponible".
            // Deliberately uneven: one picking zone is made consistently
            // slower than the other, a genuine (if small) signal to surface.
            $pickingZones = $zonesByType[StorageZoneType::Picking->value] ?? collect();
            if ($pickingZones->isNotEmpty()) {
                $zoneRapide = $pickingZones->first();
                $zoneLente = $pickingZones->count() > 1 ? $pickingZones->last() : $zoneRapide;

                foreach ($deliveries as $index => $delivery) {
                    if ($index >= 8) {
                        break;
                    }

                    $nombreLignes = $delivery->lines()->count();
                    if ($nombreLignes === 0) {
                        continue;
                    }

                    $zone = $index % 3 === 0 ? $zoneLente : $zoneRapide;
                    $secondesParLigne = $zone->is($zoneLente) ? random_int(240, 360) : random_int(30, 90);
                    $debut = Carbon::parse($delivery->date_livraison)->subHours(random_int(2, 5));

                    PickingSession::create([
                        'company_id' => $company->id,
                        'delivery_id' => $delivery->id,
                        'preparateur_id' => $owner->id,
                        'zone_principale_id' => $zone->id,
                        'debut' => $debut,
                        'fin' => $debut->copy()->addSeconds($secondesParLigne * $nombreLignes),
                        'nombre_lignes' => $nombreLignes,
                        'nombre_unites' => $nombreLignes * random_int(5, 20),
                    ]);
                }
            }

            // --- Alerts, in various niveau/statut combinations, referencing real entities ---
            $alerts = collect();
            $lowStockItem = StockItem::orderBy('quantite_disponible')->first();
            if ($lowStockItem) {
                $alerts->push(Alert::create([
                    'company_id' => $company->id,
                    'type' => 'stock_bas',
                    'agent_emetteur' => 'Agent Stock',
                    'niveau' => AlertLevel::ActionRequise,
                    'alertable_type' => StockItem::class,
                    'alertable_id' => $lowStockItem->id,
                    'titre' => 'Risque de rupture de stock',
                    'explication' => "Le stock disponible pour ce produit est très faible ({$lowStockItem->quantite_disponible} unités).",
                    'action_recommandee' => 'Lancer une commande de réapprovisionnement auprès du fournisseur principal.',
                    'echeance' => $today->copy()->addDays(3),
                    'statut' => AlertStatus::Ouverte,
                ]));
            }

            $expiringItem = StockItem::whereNotNull('dlc')->orderBy('dlc')->first();
            if ($expiringItem) {
                $alerts->push(Alert::create([
                    'company_id' => $company->id,
                    'type' => 'peremption_proche',
                    'agent_emetteur' => 'Agent Stock',
                    'niveau' => AlertLevel::Vigilance,
                    'alertable_type' => StockItem::class,
                    'alertable_id' => $expiringItem->id,
                    'titre' => 'Produit proche de la péremption',
                    'explication' => "Le lot {$expiringItem->lot} arrive à échéance le {$expiringItem->dlc?->toDateString()}.",
                    'action_recommandee' => 'Prioriser l\'écoulement de ce lot ou envisager une promotion.',
                    'echeance' => $expiringItem->dlc,
                    'statut' => AlertStatus::Ouverte,
                ]));
            }

            $overdueDelivery = $deliveries->first(fn (Delivery $d) => Carbon::parse($d->date_livraison)->isPast() && $d->statut !== DeliveryStatus::Livree);
            if ($overdueDelivery) {
                $alerts->push(Alert::create([
                    'company_id' => $company->id,
                    'type' => 'livraison_retardee',
                    'agent_emetteur' => 'Agent Transport',
                    'niveau' => AlertLevel::ActionRequise,
                    'alertable_type' => Delivery::class,
                    'alertable_id' => $overdueDelivery->id,
                    'titre' => 'Livraison en retard',
                    'explication' => 'Cette livraison devait être effectuée mais son statut n\'est toujours pas "Livrée".',
                    'action_recommandee' => 'Contacter le chauffeur et le client pour reprogrammer.',
                    'echeance' => $today,
                    'statut' => AlertStatus::Ouverte,
                ]));
            }

            $overduePo = $purchaseOrders->first(fn (PurchaseOrder $po) => $po->date_promise && Carbon::parse($po->date_promise)->isPast() && $po->statut !== PurchaseOrderStatus::Recue);
            if ($overduePo) {
                $alerts->push(Alert::create([
                    'company_id' => $company->id,
                    'type' => 'commande_en_retard',
                    'agent_emetteur' => 'Agent Achats',
                    'niveau' => AlertLevel::Vigilance,
                    'alertable_type' => PurchaseOrder::class,
                    'alertable_id' => $overduePo->id,
                    'titre' => 'Commande fournisseur en retard',
                    'explication' => 'La date de réception promise par le fournisseur est dépassée.',
                    'action_recommandee' => 'Relancer le fournisseur.',
                    'echeance' => $overduePo->date_promise,
                    'statut' => AlertStatus::Traitee,
                ]));
            }

            // --- Forecast snapshots (backtested) + the real écart alert this replaces ---
            // Runs the REAL forecast:backtest command (never a hand-rolled
            // duplicate of its logic) over the last 3 months, scoped to this
            // company: it replays DemandForecaster against the genuinely
            // seeded 6-month sales history above — including
            // $produitEnDeclin's deliberate late decline — and writes
            // already-evaluated ForecastSnapshot rows for EVERY product. 3
            // months (not the full 6) keeps migrate:fresh --seed reasonably
            // fast while still comfortably covering $produitEnDeclin's
            // 35-day decline window.
            Artisan::call('forecast:backtest', ['--company' => $company->id, '--mois' => 3]);

            // Alert generation is deliberately scoped to ONLY
            // $produitEnDeclin's snapshots, not the company's full backtest
            // batch: with 120 products backtested against inherently noisy
            // randomly-generated demo sales, ordinary statistical variance
            // alone pushes a large fraction of products past the 20%
            // threshold — real, correctly-computed gaps, but far too many to
            // be a curated, useful demo (the point of this scenario is ONE
            // clear, deliberate signal, not an alert flood). This is what
            // makes that one signal a gap App\Services\Forecasting\
            // EcartAnalyzer genuinely computed, rather than the fixed
            // 'anomalie_ventes' text this replaces.
            $snapshotsBacktestes = ForecastSnapshot::where('company_id', $company->id)
                ->where('product_id', $produitEnDeclin->id)
                ->where('origine', 'backtest')
                ->whereNotNull('ecart_pourcentage')
                ->get();

            if ($snapshotsBacktestes->isNotEmpty()) {
                // Not pushed onto $alerts: AlertEngine::creer() already logs
                // this alert's own 'creee' alert_history entry internally —
                // adding it to the generic loop below would double-log it.
                $generateurEcart = new ForecastGapAlertGenerator(CompanySettings::DEFAUT_SEUIL_ECART_PREVISION_POURCENTAGE);
                app(AlertEngine::class)->executer($company, $generateurEcart, $snapshotsBacktestes->pluck('id')->all());
            }

            $alerts->push(Alert::create([
                'company_id' => $company->id,
                'type' => 'optimisation_tournee',
                'agent_emetteur' => 'Agent Transport',
                'niveau' => AlertLevel::Vigilance,
                'titre' => 'Tournée sous-optimale détectée',
                'explication' => 'Une tournée de livraison pourrait être réorganisée pour réduire la distance parcourue.',
                'action_recommandee' => 'Revoir l\'ordre des arrêts de la tournée du jour.',
                'echeance' => $today->copy()->addDay(),
                'statut' => AlertStatus::Ouverte,
            ]));

            // --- Alert history (an audit trail entry per lifecycle event) -----
            foreach ($alerts as $alert) {
                AlertHistoryEntry::create([
                    'alert_id' => $alert->id,
                    'evenement' => 'creee',
                    'donnees' => ['type' => $alert->type, 'niveau' => $alert->niveau->value],
                    'survenu_le' => $alert->created_at ?? now(),
                    'auteur_id' => null,
                ]);

                if ($alert->statut === AlertStatus::Traitee) {
                    AlertHistoryEntry::create([
                        'alert_id' => $alert->id,
                        'evenement' => 'marquee_traitee',
                        'donnees' => null,
                        'survenu_le' => now(),
                        'auteur_id' => $owner->id,
                    ]);
                } elseif ($alert->statut === AlertStatus::Ignoree) {
                    AlertHistoryEntry::create([
                        'alert_id' => $alert->id,
                        'evenement' => 'ignoree',
                        'donnees' => ['motif' => 'Faux positif, ventes stables sur la période.'],
                        'survenu_le' => now(),
                        'auteur_id' => $owner->id,
                    ]);
                }
            }

            // --- Company settings (one row, mission-documented TPE/PME defaults) ---
            CompanySettings::create([
                'company_id' => $company->id,
                'seuil_stock_faible_jours_couverture' => CompanySettings::DEFAUT_SEUIL_STOCK_FAIBLE_JOURS,
                'seuil_surstock_jours_couverture' => CompanySettings::DEFAUT_SEUIL_SURSTOCK_JOURS,
                'seuil_dlc_jours_avant_peremption' => CompanySettings::DEFAUT_SEUIL_DLC_JOURS,
                'rotation_faible_classe_abc' => CompanySettings::DEFAUT_ROTATION_FAIBLE_CLASSE_ABC,
                'seuil_dlc_ratio_promotion' => CompanySettings::DEFAUT_SEUIL_DLC_RATIO_PROMOTION,
                'seuil_dlc_ratio_destockage' => CompanySettings::DEFAUT_SEUIL_DLC_RATIO_DESTOCKAGE,
                'seuil_dlc_ratio_liquidation' => CompanySettings::DEFAUT_SEUIL_DLC_RATIO_LIQUIDATION,
                'seuil_retards_recurrents_fournisseur' => CompanySettings::DEFAUT_SEUIL_RETARDS_RECURRENTS_FOURNISSEUR,
            ]);

            // --- Import column mappings (remembered mapping per import type) ---
            $importMappings = [
                'produits' => ['Référence' => 'reference', 'Désignation' => 'designation', 'Gamme' => 'gamme', 'Prix achat' => 'prix_achat', 'Prix vente' => 'prix_vente'],
                'ventes' => ['Date' => 'date_vente', 'Produit' => 'product_id', 'Client' => 'customer_id', 'Quantité' => 'quantite', 'Montant' => 'montant'],
                'stock' => ['Produit' => 'product_id', 'Zone' => 'storage_zone_id', 'Quantité disponible' => 'quantite_disponible', 'Lot' => 'lot', 'DLC' => 'dlc'],
                'clients' => ['Nom' => 'nom', 'Ville' => 'ville', 'Zone' => 'zone', 'Téléphone' => 'telephone'],
            ];
            foreach ($importMappings as $type => $mapping) {
                ImportColumnMapping::create([
                    'company_id' => $company->id,
                    'type' => $type,
                    'mapping' => $mapping,
                ]);
            }

            // --- Data imports (past import history, various outcomes) ---
            DataImport::factory(6)->create([
                'company_id' => $company->id,
                'user_id' => $owner->id,
            ]);

            // --- Forecasts (30/60/90-day demand, per product + per gamme/marque) ---
            $methodes = ['moyenne_mobile', 'regression_lineaire', 'saisonnier'];
            $horizons = [30, 60, 90];
            $forecastProducts = $products->random(min(40, $products->count()));
            foreach ($forecastProducts as $product) {
                $ventesMensuelles = $monthlyProductSales[$product->id] ?? [];
                $moyenneMensuelle = empty($ventesMensuelles)
                    ? fake()->randomFloat(3, 5, 80)
                    : array_sum($ventesMensuelles) / count($ventesMensuelles);

                foreach ($horizons as $horizon) {
                    Forecast::create([
                        'company_id' => $company->id,
                        'cible_type' => 'produit',
                        'cible_code' => (string) $product->id,
                        'product_id' => $product->id,
                        'horizon_jours' => $horizon,
                        'valeur' => round($moyenneMensuelle * ($horizon / 30) * fake()->randomFloat(2, 0.85, 1.15), 3),
                        'methode' => fake()->randomElement($methodes),
                        'confiance' => fake()->randomElement(Confidence::cases())->value,
                        'calcule_le' => now(),
                    ]);
                }
            }

            foreach (['gamme', 'marque'] as $cibleType) {
                $valeurs = $products->pluck($cibleType)->filter()->unique()->values();
                foreach ($valeurs as $valeur) {
                    foreach ($horizons as $horizon) {
                        Forecast::create([
                            'company_id' => $company->id,
                            'cible_type' => $cibleType,
                            'cible_code' => $valeur,
                            'product_id' => null,
                            'horizon_jours' => $horizon,
                            'valeur' => round(fake()->randomFloat(3, 100, 3000) * ($horizon / 30), 3),
                            'methode' => fake()->randomElement($methodes),
                            'confiance' => fake()->randomElement(Confidence::cases())->value,
                            'calcule_le' => now(),
                        ]);
                    }
                }
            }

            // --- Stock classifications (current Agent Stock belief per product) ---
            $classificationRaisons = [
                StockClassificationStatus::StockNormal->value => 'Le niveau de stock est cohérent avec la vitesse de vente actuelle.',
                StockClassificationStatus::StockFaible->value => 'La couverture de stock est descendue sous le seuil configuré.',
                StockClassificationStatus::RisqueRupture->value => 'Le stock disponible ne couvre plus le délai de réapprovisionnement du fournisseur.',
                StockClassificationStatus::Surstock->value => 'La couverture de stock dépasse largement le seuil configuré, immobilisant de la trésorerie.',
                StockClassificationStatus::RotationFaible->value => 'Ce produit appartient à la classe ABC C avec une rotation très faible.',
                StockClassificationStatus::DlcProche->value => 'Un ou plusieurs lots approchent de leur date limite de consommation.',
            ];
            $quantifiedStatuses = [StockClassificationStatus::RisqueRupture, StockClassificationStatus::StockFaible];

            foreach ($products as $product) {
                $statut = fake()->randomElement(StockClassificationStatus::cases());

                StockClassification::create([
                    'company_id' => $company->id,
                    'product_id' => $product->id,
                    'statut' => $statut,
                    'raison' => $classificationRaisons[$statut->value],
                    'action_recommandee' => $statut->categorieAction(),
                    'echeance' => in_array($statut, [StockClassificationStatus::RisqueRupture, StockClassificationStatus::DlcProche], true)
                        ? $today->copy()->addDays(random_int(2, 20))
                        : null,
                    'quantite_suggeree' => in_array($statut, $quantifiedStatuses, true)
                        ? fake()->randomFloat(3, 20, 300)
                        : null,
                    'fournisseur_suggere_id' => in_array($statut, $quantifiedStatuses, true)
                        ? ($product->supplier_id ?? $suppliers->random()->id)
                        : null,
                    'cout_estime' => in_array($statut, $quantifiedStatuses, true)
                        ? round(fake()->randomFloat(2, 100, 5000), 2)
                        : null,
                    'confiance' => fake()->randomElement(Confidence::cases())->value,
                    'calcule_le' => now(),
                ]);
            }

            // --- DLC risk assessments (one per lot with a DLC) -----------------
            foreach (StockItem::whereNotNull('dlc')->get() as $item) {
                $joursRestants = (int) $today->diffInDays($item->dlc, false);
                $joursNecessaires = fake()->boolean(90) ? round(fake()->randomFloat(3, 3, 60), 3) : null;
                $ratio = $joursNecessaires ? round($joursRestants / max($joursNecessaires, 0.1), 4) : null;
                $niveau = match (true) {
                    $ratio === null || $ratio >= 1.5 => DlcEscalationLevel::VenteNormaleRenforcee,
                    $ratio >= 1.0 => DlcEscalationLevel::Promotion,
                    $ratio >= 0.5 => DlcEscalationLevel::Destockage,
                    default => DlcEscalationLevel::Liquidation,
                };
                $product = $products->firstWhere('id', $item->product_id);

                DlcRiskAssessment::create([
                    'company_id' => $company->id,
                    'stock_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'jours_restants' => $joursRestants,
                    'jours_necessaires' => $joursNecessaires,
                    'ratio' => $ratio,
                    'niveau_escalade' => $niveau,
                    'quantite_non_ecoulee' => $item->quantite_disponible,
                    'valeur_a_risque' => round((float) $item->quantite_disponible * (float) ($product?->prix_vente ?? 0), 2),
                    'confiance' => fake()->randomElement(Confidence::cases())->value,
                    'explication' => "Lot {$item->lot} : {$joursRestants} jour(s) avant péremption au rythme de vente actuel.",
                    'action_recommandee' => $niveau->label(),
                    'calcule_le' => now(),
                ]);
            }

            // --- DLC loss history (6 months of the loss-prevention ledger) ----
            for ($m = 5; $m >= 0; $m--) {
                $mois = $today->copy()->subMonths($m)->startOfMonth();
                $risque = fake()->randomFloat(2, 500, 9000);

                DlcLossHistoryEntry::create([
                    'company_id' => $company->id,
                    'mois' => $mois,
                    'valeur_a_risque_detectee' => $risque,
                    'valeur_reellement_perdue' => round($risque * fake()->randomFloat(2, 0, 0.3), 2),
                ]);
            }

            // --- FIFO violations (a newer lot picked while an older one remained) ---
            $fifoZone = $fallbackZones->first() ?? $zones->first();
            foreach ($products->filter(fn (Product $p) => $p->perissable)->take(5) as $product) {
                $dlcAncien = $today->copy()->addDays(random_int(3, 10));
                $dlcRecent = $dlcAncien->copy()->addDays(random_int(15, 30));

                $lotAncien = StockItem::create([
                    'company_id' => $company->id,
                    'product_id' => $product->id,
                    'storage_zone_id' => $fifoZone->id,
                    'quantite_disponible' => fake()->randomFloat(3, 5, 40),
                    'quantite_reservee' => 0,
                    'lot' => strtoupper(fake()->bothify('LOT-#####')),
                    'dlc' => $dlcAncien,
                ]);
                $lotRecent = StockItem::create([
                    'company_id' => $company->id,
                    'product_id' => $product->id,
                    'storage_zone_id' => $fifoZone->id,
                    'quantite_disponible' => fake()->randomFloat(3, 20, 80),
                    'quantite_reservee' => 0,
                    'lot' => strtoupper(fake()->bothify('LOT-#####')),
                    'dlc' => $dlcRecent,
                ]);

                $mouvement = StockMovement::create([
                    'company_id' => $company->id,
                    'product_id' => $product->id,
                    'stock_item_id' => $lotRecent->id,
                    'type' => MovementType::Sortie,
                    'quantite' => fake()->randomFloat(3, 1, 10),
                    'motif' => 'Vente au comptoir',
                    'date_mouvement' => now(),
                    'source' => null,
                ]);

                FifoViolation::create([
                    'company_id' => $company->id,
                    'product_id' => $product->id,
                    'stock_movement_id' => $mouvement->id,
                    'stock_item_id' => $lotRecent->id,
                    'lot_plus_ancien_stock_item_id' => $lotAncien->id,
                    'quantite_restante_lot_plus_ancien' => $lotAncien->quantite_disponible,
                    'detectee_le' => now(),
                ]);
            }

            // --- Sales target + real commercial-underperformance detection ----
            // (Prompt 20) Reuses $produitEnDeclin (the same deliberately-seeded
            // decline scenario as the forecast:backtest section above): sets a
            // monthly objectif at that product's pre-decline average monthly
            // revenue, so the current month's suppressed sales genuinely miss
            // it. Then runs the REAL ventes:analyser-sous-performance command
            // (never a hand-rolled duplicate of its logic), letting the actual
            // three-reference detection + CommercialActionRecommender decide
            // whether an alert fires — a real computed signal, not fabricated.
            $moisAvantDeclin = max(1, $start->diffInMonths($debutDeclin));
            $totalAvantDeclin = (float) Sale::where('company_id', $company->id)
                ->where('product_id', $produitEnDeclin->id)
                ->whereDate('date_vente', '<', $debutDeclin->toDateString())
                ->sum('montant');
            $montantCibleMensuel = max(1000.0, round($totalAvantDeclin / $moisAvantDeclin, 2));

            SalesTarget::create([
                'company_id' => $company->id,
                'periode' => $today->copy()->startOfMonth()->toDateString(),
                'portee' => SalesTargetScope::Produit->value,
                'portee_reference' => (string) $produitEnDeclin->id,
                'product_id' => $produitEnDeclin->id,
                'quantite_cible' => null,
                'montant_cible_dh' => $montantCibleMensuel,
                'auteur_id' => $owner->id,
            ]);

            Artisan::call('ventes:analyser-sous-performance', ['--company' => $company->id]);

            // Phase 2 §6 — no post-hoc pruning here anymore: the previous
            // Prompt 20 curation deleted every sous_performance_commerciale
            // alert not about $produitEnDeclin, because a full-company sweep
            // on 120 randomly generated products genuinely tripped the
            // historique-decline threshold on far too many of them for a
            // curated demo. App\Services\Alerts\AlertEngine's materiality
            // gate (business plan §13's "simplicité") now does this job for
            // real, for every company, not just this seeder: a scope whose
            // estimated impact clears neither the CA-share nor the
            // client-count bar (see AlertEngine::estMateriel()) never
            // becomes an alert in the first place. If noise still appears
            // here, the fix is the gate's thresholds, never a seeder-side
            // delete.

            // --- Geographic analysis (Prompt 21) ------------------------------
            // Runs the REAL geographie:analyser command against the customer/
            // sales story just seeded above (Casablanca dominant, Tanger
            // growing, Fès niche, blank-zone and "Casa"-spelling customers) —
            // /analyses and its alert(s) are populated by App\Services\
            // Geographie\ZoneAnalyzer's genuine computation, never fixed text.
            Artisan::call('geographie:analyser', ['--company' => $company->id]);

            // Phase 2 §6 — same reasoning as the sous_performance_commerciale
            // note above: no post-hoc pruning anymore. The small "autres
            // clients" pool is spread across dozens of real Moroccan
            // quartier names (Maarif, Guéliz, Malabata, ...), each with only
            // a handful of random sales — exactly the "zones à trois
            // clients" noise the materiality gate (App\Services\Alerts\
            // AlertEngine::estMateriel()) exists to suppress company-wide,
            // for every generator, not just this one seeded demo.

            // --- ROI ledger (business plan §15, Prompt 22) --------------------
            // Company "activation" = end of its first successful import — set
            // directly here (this company is created fresh by this seeder,
            // after migrations already ran, so the migration's own backfill
            // never touches it). 60 days ago: leaves the 6 months of sales/
            // purchase history already seeded above as a genuine "avant la
            // plateforme" reference period for EconomieAchatCalculator, while
            // still leaving ~2 months of "depuis l'activation" history to
            // replay below. See docs/methodologie-roi.md.
            $activatedAt = $today->copy()->subDays(60);
            $company->update(['activated_at' => $activatedAt]);

            // Scenario 1 — a stockout genuinely averted (App\Services\Roi\
            // VentesRecupereesCalculator): a real 'risque_rupture' alert in
            // App\Services\Alerts\Generators\ForecastAlertGenerator's exact
            // shape (including the `stockDisponible` snapshot it captures at
            // detection time), a forecast snapshot covering that window, a
            // purchase order created after detection and received before the
            // predicted rupture date, and real stock movements proving the
            // stock genuinely never reached zero in between — nothing here is
            // read directly by the calculator without also being independently
            // checkable from these underlying rows.
            // Marge unitaire >= 20 DH exigée : avec 150 unités, le gain
            // affiché ne s'arrondit jamais à "0 DH" (Money::dh() n'a pas de
            // décimales) — un vrai gain qui s'affiche comme nul nuirait à la
            // confiance dans le chiffre, alors que le calcul lui-même reste
            // correct quel que soit le produit.
            $margeSuffisante = fn (Product $p): bool => ((float) $p->prix_vente - (float) $p->prix_achat) >= 20.0;
            $produitRupture = $activeProducts->first(
                fn (Product $p): bool => $p->id !== $produitEnDeclin->id
                    && ! isset($monthlyProductSales[$p->id]) && $margeSuffisante($p)
            ) ?? $activeProducts->first(
                fn (Product $p): bool => $p->id !== $produitEnDeclin->id && $margeSuffisante($p)
            ) ?? $activeProducts->first(fn (Product $p): bool => $p->id !== $produitEnDeclin->id);

            $detectionRupture = $activatedAt->copy()->addDays(10);
            $echeanceRupture = $detectionRupture->copy()->addDays(14);
            $commandeRuptureDate = $detectionRupture->copy()->addDays(2);
            $receptionRuptureDate = $detectionRupture->copy()->addDays(10);
            $stockADetectionRupture = 40.0;
            $quantitePrevueRupture = 150.0;

            ForecastSnapshot::create([
                'company_id' => $company->id,
                'product_id' => $produitRupture->id,
                'genere_le' => $detectionRupture->copy()->subDay(),
                'horizon_jours' => 30,
                'periode_debut' => $detectionRupture->copy()->subDays(5),
                'periode_fin' => $detectionRupture->copy()->addDays(25),
                'quantite_prevue' => $quantitePrevueRupture,
                'methode' => 'moyenne_mobile_ponderee',
                'confiance' => Confidence::Elevee->value,
                'origine' => 'reel',
            ]);

            $alerteRupture = Alert::create([
                'company_id' => $company->id,
                'type' => 'risque_rupture',
                'agent_emetteur' => 'agent_prevision',
                'niveau' => AlertLevel::ActionRequise,
                'alertable_type' => Product::class,
                'alertable_id' => $produitRupture->id,
                'titre' => "Risque de rupture — {$produitRupture->nom}",
                'explication' => "Le stock disponible ({$stockADetectionRupture} unités) ne couvre plus le "
                    ."délai de réapprovisionnement du fournisseur.",
                'action_recommandee' => "Passer une commande de {$quantitePrevueRupture} unités avant le "
                    .$echeanceRupture->format('d/m/Y').'.',
                'echeance' => $echeanceRupture->toDateString(),
                'statut' => AlertStatus::Traitee,
                'premiere_detection_le' => $detectionRupture,
                'derniere_detection_le' => $detectionRupture,
                'derniere_donnees' => [
                    'stockDisponible' => $stockADetectionRupture,
                    'joursAvantRupture' => 14,
                    'quantiteRecommandee' => $quantitePrevueRupture,
                ],
            ]);

            AlertHistoryEntry::create([
                'alert_id' => $alerteRupture->id,
                'evenement' => 'resolue_automatiquement',
                'donnees' => null,
                'survenu_le' => $receptionRuptureDate,
                'auteur_id' => null,
            ]);

            $poRupture = PurchaseOrder::create([
                'company_id' => $company->id,
                'supplier_id' => $produitRupture->supplier_id ?? $suppliers->random()->id,
                'date_commande' => $commandeRuptureDate,
                'date_promise' => $commandeRuptureDate->copy()->addDays(7),
                'date_reception_reelle' => $receptionRuptureDate,
                'statut' => PurchaseOrderStatus::Recue,
            ]);
            $purchaseOrders->push($poRupture);

            PurchaseOrderLine::create([
                'company_id' => $company->id,
                'purchase_order_id' => $poRupture->id,
                'product_id' => $produitRupture->id,
                'quantite_commandee' => $quantitePrevueRupture,
                'quantite_recue' => $quantitePrevueRupture,
            ]);

            // Balance rejouée par VentesRecupereesCalculator : 40 (détection)
            // -15 -10 (ventes pendant le délai) = 15, jamais nul, puis +150 à
            // la réception.
            StockMovement::create([
                'company_id' => $company->id,
                'product_id' => $produitRupture->id,
                'type' => MovementType::Sortie,
                'quantite' => 15,
                'motif' => 'Ventes pendant le délai de réapprovisionnement',
                'date_mouvement' => $detectionRupture->copy()->addDays(3)->setTime(12, 0),
                'source' => null,
            ]);
            StockMovement::create([
                'company_id' => $company->id,
                'product_id' => $produitRupture->id,
                'type' => MovementType::Sortie,
                'quantite' => 10,
                'motif' => 'Ventes pendant le délai de réapprovisionnement',
                'date_mouvement' => $detectionRupture->copy()->addDays(6)->setTime(12, 0),
                'source' => null,
            ]);
            StockMovement::create([
                'company_id' => $company->id,
                'product_id' => $produitRupture->id,
                'type' => MovementType::Entree,
                'quantite' => $quantitePrevueRupture,
                'motif' => 'Réception fournisseur',
                'date_mouvement' => $receptionRuptureDate->copy()->setTime(9, 0),
                'source' => null,
            ]);

            // Scenario 2 — a churned customer genuinely won back (App\Services\
            // Roi\ClientsRecuperesCalculator): 4 regular purchases every 15
            // days (a real rhythm CustomerChurnDetector can compute from), a
            // 40-day silence (clears both its relative and absolute
            // thresholds), then a real new sale within the 60-day return
            // window this company's settings default to.
            $clientRecupere = $autresClients->first();
            if ($clientRecupere !== null) {
                $produitRetour = $activeProducts->first(
                    fn (Product $p): bool => $p->id !== $produitEnDeclin->id && $p->id !== $produitRupture->id
                ) ?? $activeProducts->first();

                foreach ([95, 80, 65, 50] as $joursAvant) {
                    Sale::create([
                        'company_id' => $company->id,
                        'date_vente' => $today->copy()->subDays($joursAvant)->toDateString(),
                        'product_id' => $produitRetour->id,
                        'customer_id' => $clientRecupere->id,
                        'quantite' => 10,
                        'montant' => 800.0,
                        'ville' => $clientRecupere->ville,
                        'zone' => $clientRecupere->zone,
                        'canal' => 'Vente directe',
                    ]);
                }

                // Le retour : 40 jours après le dernier achat habituel — au
                //-delà du seuil de rupture (30 jours) mais dans la fenêtre de
                // retour (60 jours par défaut).
                Sale::create([
                    'company_id' => $company->id,
                    'date_vente' => $today->copy()->subDays(10)->toDateString(),
                    'product_id' => $produitRetour->id,
                    'customer_id' => $clientRecupere->id,
                    'quantite' => 11,
                    'montant' => 900.0,
                    'ville' => $clientRecupere->ville,
                    'zone' => $clientRecupere->zone,
                    'canal' => 'Vente directe',
                ]);
            }

            // Rejoue la VRAIE commande roi:calculer une fois par mois depuis
            // l'activation, puis une dernière fois "aujourd'hui" — la même
            // commande que la planification nocturne exécute, jamais un
            // calcul dupliqué à la main (même technique que forecast:backtest,
            // qui rejoue déjà App\Console\Commands\RunForecastCommand à des
            // dates de coupe passées). Utile en particulier pour
            // economie_achat, dont le taux "actuel" dépend réellement de la
            // date de référence utilisée à chaque rejeu.
            $curseurRoi = $activatedAt->copy()->startOfMonth();
            while ($curseurRoi->lte($today)) {
                Artisan::call('roi:calculer', [
                    '--company' => $company->id,
                    '--date' => $curseurRoi->toDateString(),
                ]);
                $curseurRoi->addMonth();
            }
            Artisan::call('roi:calculer', ['--company' => $company->id]);

            // --- Narrative usage logs (AI narration cost/audit trail) ---------
            $narrativeAgents = ['executif', 'stock', 'transport', 'achats', 'dlc'];
            foreach ($narrativeAgents as $agent) {
                for ($i = 0; $i < 3; $i++) {
                    $succes = fake()->boolean(90);
                    NarrativeUsageLog::create([
                        'company_id' => $company->id,
                        'agent' => $agent,
                        'modele' => 'claude-sonnet-5',
                        'tokens_entree' => fake()->numberBetween(50, 300),
                        'tokens_sortie' => $succes ? fake()->numberBetween(20, 150) : 0,
                        'cout_estime_centimes' => $succes ? fake()->numberBetween(1, 15) : null,
                        'succes' => $succes,
                    ]);
                }
            }

            $this->command?->info(sprintf(
                'Demo seed OK: %d products, %d suppliers, %d customers, %d sales, %d purchase orders, %d deliveries, '
                .'%d alerts, %d forecasts, %d stock classifications, %d DLC risk assessments, %d FIFO violations, '
                .'%d sales targets, %d commercial underperformance alerts, %d geographie alerts, %d roi gains, '
                .'%d picking sessions.',
                $products->count(),
                $suppliers->count(),
                $customers->count(),
                Sale::count(),
                $purchaseOrders->count(),
                $deliveries->count(),
                $alerts->count(),
                Forecast::count(),
                StockClassification::count(),
                DlcRiskAssessment::count(),
                FifoViolation::count(),
                SalesTarget::count(),
                Alert::where('company_id', $company->id)->where('type', 'sous_performance_commerciale')->count(),
                Alert::where('company_id', $company->id)->where('type', 'geographie_zone')->count(),
                RoiGain::where('company_id', $company->id)->count(),
                PickingSession::where('company_id', $company->id)->count(),
            ));
        });
    }
}
