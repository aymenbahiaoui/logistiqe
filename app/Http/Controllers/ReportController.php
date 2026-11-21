<?php

namespace App\Http\Controllers;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Enums\DeliveryStatus;
use App\Enums\PurchaseOrderStatus;
use App\Models\Alert;
use App\Models\Delivery;
use App\Models\Forecast;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\StockItem;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Rapports" screen — /rapports. The six report cards each generate a real
 * Excel (.xlsx) file from the company's data (`generer()`), with headings in
 * the language the user has selected (fr / en / ar).
 */
class ReportController extends Controller
{
    private const TYPES = ['activity', 'suppliers', 'costs', 'demand', 'executive', 'delivery'];

    /** Headings per language: key => [fr, en, ar]. */
    private const LABELS = [
        'title.activity' => ["Rapport d'activité", 'Activity report', 'تقرير النشاط'],
        'title.suppliers' => ['Performance des fournisseurs', 'Supplier performance', 'أداء الموردين'],
        'title.costs' => ['Analyse des coûts', 'Cost analysis', 'تحليل التكاليف'],
        'title.demand' => ['Prévision de la demande', 'Demand forecast', 'توقعات الطلب'],
        'title.executive' => ['Tableau de bord exécutif', 'Executive dashboard', 'لوحة القيادة التنفيذية'],
        'title.delivery' => ['Rapport de livraison', 'Delivery report', 'تقرير التسليم'],
        'indicator' => ['Indicateur', 'Indicator', 'المؤشر'],
        'value' => ['Valeur', 'Value', 'القيمة'],
        'supplier' => ['Fournisseur', 'Supplier', 'المورد'],
        'product' => ['Produit', 'Product', 'المنتج'],
        'status' => ['Statut', 'Status', 'الحالة'],
        'date' => ['Date', 'Date', 'التاريخ'],
        'zone' => ['Zone', 'Zone', 'المنطقة'],
        'vehicle' => ['Véhicule', 'Vehicle', 'المركبة'],
        'active' => ['Actif', 'Active', 'نشط'],
        'yes' => ['Oui', 'Yes', 'نعم'],
        'no' => ['Non', 'No', 'لا'],
        'sales_count' => ['Nombre de ventes (30 j)', 'Number of sales (30 d)', 'عدد المبيعات (30 يوماً)'],
        'sales_qty' => ['Quantité vendue (30 j)', 'Quantity sold (30 d)', 'الكمية المباعة (30 يوماً)'],
        'sales_revenue' => ["Chiffre d'affaires (30 j, DH)", 'Revenue (30 d, MAD)', 'رقم المعاملات (30 يوماً، د.م.)'],
        'po_count' => ["Commandes d'achat passées (30 j)", 'Purchase orders placed (30 d)', 'طلبات الشراء المنجزة (30 يوماً)'],
        'po_pending' => ['Commandes en cours', 'Orders in progress', 'الطلبات الجارية'],
        'deliveries_total' => ['Livraisons (30 j)', 'Deliveries (30 d)', 'عمليات التسليم (30 يوماً)'],
        'deliveries_done' => ['Livraisons effectuées (30 j)', 'Deliveries completed (30 d)', 'عمليات التسليم المنجزة (30 يوماً)'],
        'deliveries_late' => ['Livraisons en retard', 'Late deliveries', 'عمليات التسليم المتأخرة'],
        'alerts_open' => ['Alertes ouvertes', 'Open alerts', 'التنبيهات المفتوحة'],
        'alerts_action' => ['Alertes « action requise »', '"Action required" alerts', 'تنبيهات « إجراء مطلوب »'],
        'products_active' => ['Produits actifs', 'Active products', 'المنتجات النشطة'],
        'stock_value' => ['Valeur du stock (DH)', 'Stock value (MAD)', 'قيمة المخزون (د.م.)'],
        'lead_announced' => ['Délai annoncé (j)', 'Announced lead time (d)', 'المهلة المعلنة (ي)'],
        'lead_actual' => ['Délai constaté moyen (j)', 'Average actual lead time (d)', 'متوسط المهلة الفعلية (ي)'],
        'orders' => ['Commandes', 'Orders', 'الطلبات'],
        'orders_received' => ['Commandes reçues', 'Orders received', 'الطلبات المستلمة'],
        'orders_late' => ['Commandes en retard', 'Late orders', 'الطلبات المتأخرة'],
        'incidents' => ['Lignes avec incident', 'Lines with incident', 'الأسطر ذات الحوادث'],
        'late_rate' => ['Taux de retard (%)', 'Late rate (%)', 'نسبة التأخر (%)'],
        'spend_90' => ['Dépenses d\'achat (90 j, DH)', 'Purchase spend (90 d, MAD)', 'نفقات الشراء (90 يوماً، د.م.)'],
        'spend_share' => ['Part des dépenses (%)', 'Share of spend (%)', 'حصة النفقات (%)'],
        'total' => ['Total', 'Total', 'المجموع'],
        'target_type' => ['Type de cible', 'Target type', 'نوع الهدف'],
        'target_code' => ['Cible', 'Target', 'الهدف'],
        'horizon' => ['Horizon (jours)', 'Horizon (days)', 'الأفق (أيام)'],
        'forecast' => ['Demande prévue', 'Forecast demand', 'الطلب المتوقع'],
        'method' => ['Méthode', 'Method', 'الطريقة'],
        'confidence' => ['Confiance', 'Confidence', 'الثقة'],
        'computed' => ['Calculé le', 'Computed on', 'تاريخ الاحتساب'],
        'lines' => ['Arrêts', 'Stops', 'المحطات'],
        'lines_done' => ['Livrés', 'Delivered', 'المسلمة'],
        'lines_failed' => ['Non livrés', 'Not delivered', 'غير المسلمة'],
        'lines_postponed' => ['Reportés', 'Postponed', 'المؤجلة'],
        'success_rate' => ['Taux de réussite (%)', 'Success rate (%)', 'نسبة النجاح (%)'],
    ];

    private const STATUS = [
        'planifiee' => ['Planifiée', 'Planned', 'مخططة'],
        'en_cours' => ['En cours', 'In progress', 'جارية'],
        'livree' => ['Livrée', 'Delivered', 'تم التسليم'],
        'annulee' => ['Annulée', 'Cancelled', 'ملغاة'],
    ];

    public function index(Request $request): Response
    {
        return Inertia::render('Rapports');
    }

    public function generer(Request $request, string $type): StreamedResponse
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $lang = in_array($request->query('lang'), ['fr', 'en', 'ar'], true) ? $request->query('lang') : 'fr';
        $idx = ['fr' => 0, 'en' => 1, 'ar' => 2][$lang];
        $l = fn (string $key): string => self::LABELS[$key][$idx];

        [$headings, $rows] = match ($type) {
            'activity' => $this->activity($l),
            'suppliers' => $this->suppliers($l),
            'costs' => $this->costs($l),
            'demand' => $this->demand($l),
            'executive' => $this->executive($l),
            'delivery' => $this->delivery($l, $idx),
        };

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($l('title.'.$type), 0, 31));
        $sheet->setRightToLeft($lang === 'ar');

        $sheet->setCellValue('A1', $l('title.'.$type));
        $sheet->setCellValue('A2', now()->format('Y-m-d H:i'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->fromArray($headings, null, 'A4');
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headings));
        $sheet->getStyle("A4:{$lastCol}4")->getFont()->setBold(true);
        $sheet->getStyle("A4:{$lastCol}4")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFDBEAFE');

        if ($rows !== []) {
            $sheet->fromArray($rows, null, 'A5');
        }
        for ($i = 1; $i <= count($headings); $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }

        $filename = $type.'-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function activity(callable $l): array
    {
        $since = now()->subDays(30)->toDateString();
        $sales = Sale::where('date_vente', '>=', $since);
        $deliveries = Delivery::where('date_livraison', '>=', $since);

        return [[$l('indicator'), $l('value')], [
            [$l('sales_count'), (clone $sales)->count()],
            [$l('sales_qty'), (float) (clone $sales)->sum('quantite')],
            [$l('sales_revenue'), (float) (clone $sales)->sum('montant')],
            [$l('po_count'), PurchaseOrder::where('date_commande', '>=', $since)->count()],
            [$l('po_pending'), PurchaseOrder::whereIn('statut', [
                PurchaseOrderStatus::Envoyee, PurchaseOrderStatus::Confirmee, PurchaseOrderStatus::PartiellementRecue,
            ])->count()],
            [$l('deliveries_total'), (clone $deliveries)->count()],
            [$l('deliveries_done'), (clone $deliveries)->where('statut', DeliveryStatus::Livree)->count()],
            [$l('alerts_open'), Alert::where('statut', AlertStatus::Ouverte)->count()],
        ]];
    }

    private function suppliers(callable $l): array
    {
        $rows = Supplier::with(['purchaseOrders.lines'])->orderBy('nom')->get()->map(function (Supplier $s) use ($l) {
            $orders = $s->purchaseOrders;
            $received = $orders->filter(fn ($o) => $o->date_reception_reelle !== null);
            $actual = $received->isNotEmpty()
                ? round($received->avg(fn ($o) => $o->date_commande->diffInDays($o->date_reception_reelle)), 1)
                : null;
            $late = $received->filter(fn ($o) => $o->date_promise !== null && $o->date_reception_reelle->gt($o->date_promise))->count();
            $incidents = $orders->sum(fn ($o) => $o->lines->where('incident', true)->count());

            return [
                $s->nom,
                $s->actif ? $l('yes') : $l('no'),
                $s->delai_annonce_jours,
                $actual,
                $orders->count(),
                $received->count(),
                $late,
                $received->isNotEmpty() ? round($late / $received->count() * 100, 1) : null,
                $incidents,
            ];
        })->all();

        return [[
            $l('supplier'), $l('active'), $l('lead_announced'), $l('lead_actual'), $l('orders'),
            $l('orders_received'), $l('orders_late'), $l('late_rate'), $l('incidents'),
        ], $rows];
    }

    private function costs(callable $l): array
    {
        $since = now()->subDays(90)->toDateString();
        $orders = PurchaseOrder::with(['supplier', 'lines'])
            ->where('date_commande', '>=', $since)
            ->where('statut', '!=', PurchaseOrderStatus::Annulee)
            ->get();

        $perSupplier = $orders->groupBy(fn ($o) => $o->supplier?->nom ?? '—')->map(
            fn ($group) => $group->sum(fn ($o) => $o->lines->sum(
                fn ($line) => (float) $line->quantite_commandee * (float) ($line->prix_unitaire_commande ?? 0)
                    * (1 - ((float) ($line->remise_pourcentage ?? 0)) / 100)
            ))
        )->sortDesc();

        $total = (float) $perSupplier->sum();
        $rows = $perSupplier->map(fn ($v, $name) => [
            $name, round($v, 2), $total > 0 ? round($v / $total * 100, 1) : 0,
        ])->values()->all();
        $rows[] = [$l('total'), round($total, 2), $total > 0 ? 100 : 0];

        return [[$l('supplier'), $l('spend_90'), $l('spend_share')], $rows];
    }

    private function demand(callable $l): array
    {
        $rows = Forecast::with('product')->orderBy('cible_type')->orderBy('cible_code')->get()->map(fn (Forecast $f) => [
            $f->cible_type,
            $f->cible_code,
            $f->product?->designation,
            $f->horizon_jours,
            (float) $f->valeur,
            $f->methode,
            $f->confiance,
            $f->calcule_le?->format('Y-m-d H:i'),
        ])->all();

        return [[
            $l('target_type'), $l('target_code'), $l('product'), $l('horizon'),
            $l('forecast'), $l('method'), $l('confidence'), $l('computed'),
        ], $rows];
    }

    private function executive(callable $l): array
    {
        $since = now()->subDays(30)->toDateString();
        $stockValue = StockItem::with('product')->get()
            ->sum(fn (StockItem $i) => (float) $i->quantite_disponible * (float) ($i->product?->prix_achat ?? 0));

        return [[$l('indicator'), $l('value')], [
            [$l('sales_revenue'), (float) Sale::where('date_vente', '>=', $since)->sum('montant')],
            [$l('products_active'), Product::where('actif', true)->count()],
            [$l('stock_value'), round($stockValue, 2)],
            [$l('po_pending'), PurchaseOrder::whereIn('statut', [
                PurchaseOrderStatus::Envoyee, PurchaseOrderStatus::Confirmee, PurchaseOrderStatus::PartiellementRecue,
            ])->count()],
            [$l('deliveries_late'), Delivery::whereIn('statut', [DeliveryStatus::Planifiee, DeliveryStatus::EnCours])
                ->where('date_livraison', '<', now()->toDateString())->count()],
            [$l('alerts_open'), Alert::where('statut', AlertStatus::Ouverte)->count()],
            [$l('alerts_action'), Alert::where('statut', AlertStatus::Ouverte)->where('niveau', AlertLevel::ActionRequise)->count()],
        ]];
    }

    private function delivery(callable $l, int $idx): array
    {
        $rows = Delivery::with(['vehicle', 'storageZone', 'lines'])
            ->orderByDesc('date_livraison')->limit(500)->get()->map(function (Delivery $d) use ($idx) {
                $lines = $d->lines;
                $done = $lines->filter(fn ($x) => $x->statut->value === 'livree')->count();
                $failed = $lines->filter(fn ($x) => $x->statut->value === 'non_livree')->count();
                $postponed = $lines->filter(fn ($x) => $x->statut->value === 'reportee')->count();

                return [
                    $d->date_livraison?->format('Y-m-d'),
                    $d->vehicle?->nom,
                    $d->storageZone?->nom,
                    self::STATUS[$d->statut->value][$idx] ?? $d->statut->value,
                    $lines->count(),
                    $done,
                    $failed,
                    $postponed,
                    $lines->count() > 0 ? round($done / $lines->count() * 100, 1) : null,
                ];
            })->all();

        return [[
            $l('date'), $l('vehicle'), $l('zone'), $l('status'), $l('lines'),
            $l('lines_done'), $l('lines_failed'), $l('lines_postponed'), $l('success_rate'),
        ], $rows];
    }
}
