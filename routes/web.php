<?php

use App\Http\Controllers\AchatController;
use App\Http\Controllers\AgentDemoController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataImportController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DlcController;
use App\Http\Controllers\ForecastController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PickingSessionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoiController;
use App\Http\Controllers\SalesTargetController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockClassificationController;
use App\Http\Controllers\StorageZoneController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupportSessionController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'welcome'])->name('welcome');

// Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
// entry point for a support (impersonation) session. Deliberately OUTSIDE
// every auth group (no session exists yet at this point) and POST-only
// (see SupportSessionController's docblock for why never GET); excepted
// from CSRF verification in bootstrap/app.php since it carries its own
// authenticity proof (selector/secret + IP/user-agent binding).
Route::post('/support/entrer', [SupportSessionController::class, 'entrer'])->name('support.entrer');

Route::middleware(['auth', 'support.session', 'company.active'])->group(function () {
    // A plain GET (never blocked by the support-session read-only guard,
    // which only restricts non-GET) — see SupportSessionController::quitter().
    Route::get('/support/quitter', [SupportSessionController::class, 'quitter'])->name('support.quitter');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/forecast', [ForecastController::class, 'index'])->name('forecast');

    // Scripted AI-agent demonstration — no feature gate, no computed props
    // (see AgentDemoController's docblock).
    Route::get('/agent-demo', [AgentDemoController::class, 'index'])->name('agent-demo');

    Route::prefix('objectifs')->name('objectifs.')->group(function () {
        Route::get('/', [SalesTargetController::class, 'index'])->name('index');
        Route::post('/', [SalesTargetController::class, 'store'])->name('store');
        Route::put('/{salesTarget}', [SalesTargetController::class, 'update'])->name('update');
        Route::delete('/{salesTarget}', [SalesTargetController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('stock')->name('stock.')->group(function () {
        Route::get('/', [StockClassificationController::class, 'index'])->name('index');
        Route::post('/recalculer', [StockClassificationController::class, 'recalculer'])->name('recalculer');
        Route::post('/{stockClassification}/accepter-proposition', [StockClassificationController::class, 'accepterProposition'])->name('accepter-proposition');
    });

    Route::prefix('dlc')->name('dlc.')->middleware('feature:dlc')->group(function () {
        Route::get('/', [DlcController::class, 'index'])->name('index');
    });

    Route::prefix('alertes')->name('alertes.')->group(function () {
        Route::get('/', [AlertController::class, 'index'])->name('index');
        Route::post('/{alert}/marquer-traitee', [AlertController::class, 'marquerTraitee'])->name('marquer-traitee');
        Route::post('/{alert}/ignorer', [AlertController::class, 'ignorer'])->name('ignorer');
        Route::post('/{alert}/reporter', [AlertController::class, 'reporter'])->name('reporter');
        Route::post('/{alert}/valider', [AlertController::class, 'valider'])->name('valider');
    });

    Route::prefix('produits')->name('produits.')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::put('/{product}', [ProductController::class, 'update'])->name('update');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('fournisseurs')->name('fournisseurs.')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->name('index');
        Route::get('/{supplier}', [SupplierController::class, 'show'])->name('show');
        Route::post('/', [SupplierController::class, 'store'])->name('store');
        Route::put('/{supplier}', [SupplierController::class, 'update'])->name('update');
        Route::delete('/{supplier}', [SupplierController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('clients')->name('clients.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
        Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('vehicules')->name('vehicules.')->middleware('feature:transport')->group(function () {
        Route::get('/', [VehicleController::class, 'index'])->name('index');
        Route::post('/', [VehicleController::class, 'store'])->name('store');
        Route::put('/{vehicle}', [VehicleController::class, 'update'])->name('update');
        Route::delete('/{vehicle}', [VehicleController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('zones-stockage')->name('zones-stockage.')->middleware('feature:entrepot')->group(function () {
        Route::get('/', [StorageZoneController::class, 'index'])->name('index');
        Route::post('/', [StorageZoneController::class, 'store'])->name('store');
        Route::put('/{storageZone}', [StorageZoneController::class, 'update'])->name('update');
        Route::delete('/{storageZone}', [StorageZoneController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('achats')->name('achats.')->middleware('feature:achats')->group(function () {
        Route::get('/', [AchatController::class, 'index'])->name('index');
        Route::post('/{purchaseOrder}/envoyer', [AchatController::class, 'envoyer'])->name('envoyer');
        Route::post('/{purchaseOrder}/confirmer', [AchatController::class, 'confirmer'])->name('confirmer');
        Route::post('/{purchaseOrder}/recevoir', [AchatController::class, 'recevoir'])->name('recevoir');
        Route::post('/{purchaseOrder}/annuler', [AchatController::class, 'annuler'])->name('annuler');
        Route::post('/{purchaseOrder}/modifier-prix', [AchatController::class, 'modifierPrix'])->name('modifier-prix');
    });

    Route::prefix('livraisons')->name('livraisons.')->middleware('feature:transport')->group(function () {
        Route::get('/', [DeliveryController::class, 'index'])->name('index');
        Route::post('/planifier', [DeliveryController::class, 'planifier'])->name('planifier');
        Route::post('/lignes/{deliveryLine}/marquer', [DeliveryController::class, 'marquerLigne'])->name('lignes.marquer');
        Route::post('/lignes/{deliveryLine}/monter', [DeliveryController::class, 'monter'])->name('lignes.monter');
        Route::post('/lignes/{deliveryLine}/descendre', [DeliveryController::class, 'descendre'])->name('lignes.descendre');
        Route::get('/{delivery}/feuille-de-route', [DeliveryController::class, 'feuilleDeRoute'])->name('feuille-de-route');
        Route::post('/{delivery}/picking/demarrer', [PickingSessionController::class, 'demarrer'])->name('picking.demarrer');
        Route::post('/{delivery}/picking/terminer', [PickingSessionController::class, 'terminer'])->name('picking.terminer');
    });

    Route::prefix('analyses')->name('analyses.')->group(function () {
        Route::get('/', [AnalyticsController::class, 'index'])->name('index');
    });

    // Business plan §15 — no feature gate: available on every plan
    // (Essential included), c'est elle qui justifie l'abonnement.
    Route::prefix('roi')->name('roi.')->group(function () {
        Route::get('/', [RoiController::class, 'index'])->name('index');
    });

    Route::prefix('rapports')->name('rapports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/{type}/generer', [ReportController::class, 'generer'])->name('generer');
    });

    Route::prefix('parametres')->name('parametres.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/profil', [SettingsController::class, 'updateProfil'])->name('profil');
        Route::put('/contraintes-commerciales', [SettingsController::class, 'updateContraintesCommerciales'])->name('contraintes-commerciales');
        // Intelligence Logistique Console (back-office éditeur, dépôt
        // séparé) — the client's own end of support-session revocation
        // (docs/architecture-console.md §5/§6 in that other repo): this is
        // the REAL user's own normal session acting on their company's
        // support-session history, never itself a support session, so
        // EnsureSupportSessionIsValid's read-only guard never applies here.
        Route::post('/sessions-support/{consoleImpersonationToken}/revoquer', [SettingsController::class, 'revoquerSessionSupport'])->name('sessions-support.revoquer');
    });

    Route::prefix('imports')->name('imports.')->group(function () {
        Route::get('/', [DataImportController::class, 'create'])->name('create');
        Route::post('/', [DataImportController::class, 'store'])->name('store');
        Route::get('/{dataImport}/mapping', [DataImportController::class, 'mapping'])->name('mapping');
        Route::post('/{dataImport}/mapping', [DataImportController::class, 'saveMapping'])->name('mapping.store');
        Route::get('/{dataImport}/review', [DataImportController::class, 'review'])->name('review');
        Route::post('/{dataImport}/confirm', [DataImportController::class, 'confirm'])->name('confirm');
        Route::get('/{dataImport}', [DataImportController::class, 'show'])->name('show');
    });
});

require __DIR__.'/auth.php';

// "dlc" (Suivi DLC) -> DlcController is a 12th SidebarNav entry, conditionally
// rendered only for a company with at least one perishable product (see
// App\Http\Middleware\HandleInertiaRequests::share() and SidebarNav.jsx) —
// the route itself always exists for direct navigation/tests.
//
// All 13 unconditional SidebarNav items have a real, routed page (see
// resources/js/components/logistics-dashboard/SidebarNav.jsx's `routeNames`
// map): "dashboard" -> DashboardController, "forecast" -> ForecastController,
// "objectifs" -> SalesTargetController (Prompt 20 — business plan §5's
// three-reference sous-performance detection), "roi" -> RoiController
// (business plan §15's ROI ledger — no feature gate, every plan), "stock" -> StockClassificationController, "warehouses" -> zones-stockage
// (StorageZoneController — see that controller's docblock for why the real
// schema's `storage_zones` stands in for "Entrepôts"), "purchasing" ->
// achats (AchatController), "suppliers" -> fournisseurs (SupplierController),
// "transport" -> vehicules (VehicleController — see that controller's
// docblock for why the real schema's `vehicles` stands in for "Transport"),
// "deliveries" -> livraisons (DeliveryController), "analytics" -> analyses
// (AnalyticsController), "reports" -> rapports (ReportController),
// "settings" -> parametres (SettingsController).
//
// The supervisor back-office (companies, billing, activity log, platform
// settings) lives in the separate admin project (Intelligence Logistique
// Console); its former client-side mock toggle was removed from Dashboard.jsx.
//
// "alertes" (journal d'alertes) and "produits"/"clients" (reference data
// CRUD) are wired but have no SidebarNav entry — see AlertController,
// ProductController, CustomerController above.
