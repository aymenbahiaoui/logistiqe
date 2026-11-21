// Mock data for the "Intelligence Logistique" control-tower dashboard.
// All content is in French per product spec (Moroccan logistics market, EUR currency).

export const sidebarNav = [
  { key: "dashboard", label: "Tableau de bord", icon: "LayoutDashboard" },
  { key: "forecast", label: "Prévisions IA", icon: "Sparkles" },
  // Scripted AI-agent demonstration (App\Http\Controllers\AgentDemoController)
  // — a presentation surface, not a data-backed page. Same object shape as
  // every other entry.
  { key: "agentDemo", label: "Démo agent IA", icon: "Bot" },
  // Prompt 20 — objectifs commerciaux + détection de sous-performance à
  // trois références. Same object shape as every other entry.
  { key: "objectifs", label: "Objectifs", icon: "ClipboardList" },
  // Business plan §15 — ROI ledger (gains attribués à la plateforme).
  { key: "roi", label: "Retour sur investissement", icon: "TrendingUp" },
  { key: "stock", label: "Stocks", icon: "Package" },
  // New sibling entry for the DLC/expiry loss-prevention module — only
  // rendered by SidebarNav.jsx when the current company has at least one
  // perishable product (see auth.company.aDesProduitsPerissables), same
  // object shape as every other entry so the existing lookup/render logic
  // needs no changes beyond that one conditional.
  { key: "dlc", label: "Suivi DLC", icon: "CalendarClock" },
  { key: "warehouses", label: "Entrepôts", icon: "Warehouse" },
  { key: "purchasing", label: "Achats", icon: "ShoppingCart" },
  { key: "suppliers", label: "Fournisseurs", icon: "Users" },
  { key: "transport", label: "Transport", icon: "Truck" },
  { key: "deliveries", label: "Livraisons", icon: "PackageCheck" },
  { key: "analytics", label: "Analyses", icon: "BarChart3" },
  { key: "reports", label: "Rapports", icon: "FileText" },
  { key: "settings", label: "Paramètres", icon: "Settings" },
];

export const currentUser = {
  name: "Aymen Bahiaoui",
  role: "Administrateur",
  city: "Casablanca",
  temperatureC: 22,
};

export const kpis = [
  {
    key: "stock",
    label: "Stock total",
    value: "248 500 u",
    change: "+8 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. semaine dernière",
    icon: "Boxes",
    color: "blue",
  },
  {
    key: "orders",
    label: "Commandes en cours",
    value: "124",
    change: "+12 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. semaine dernière",
    icon: "ClipboardList",
    color: "violet",
  },
  {
    key: "deliveries",
    label: "Livraisons en cours",
    value: "38",
    change: "+6 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. semaine dernière",
    icon: "Truck",
    color: "cyan",
  },
  {
    key: "alerts",
    label: "Alertes",
    value: "7",
    change: "+3",
    changeDirection: "up",
    changeGood: false,
    note: "nouvelles alertes",
    icon: "AlertTriangle",
    color: "amber",
    highlight: true,
  },
];

export const revenueKpi = {
  label: "Chiffre d'affaires (30 jours)",
  value: "2 485 000 €",
  change: "+18 %",
  changeDirection: "up",
  changeGood: true,
  sparkline: [62, 58, 65, 70, 68, 74, 80, 78, 85, 90, 88, 95, 100],
};

// Demand & sales evolution — 5 to 12 May
export const demandChartData = [
  { date: "5 Mai", ventesReelles: 12800, previsionsIA: 13000 },
  { date: "6 Mai", ventesReelles: 14200, previsionsIA: 14500 },
  { date: "7 Mai", ventesReelles: 13600, previsionsIA: 14100 },
  { date: "8 Mai", ventesReelles: 15900, previsionsIA: 16200 },
  { date: "9 Mai", ventesReelles: 17100, previsionsIA: 17800 },
  { date: "10 Mai", ventesReelles: 18420, previsionsIA: 20300 },
  { date: "11 Mai", ventesReelles: 19800, previsionsIA: 20100 },
  { date: "12 Mai", ventesReelles: 21500, previsionsIA: 21900 },
];

export const defaultActiveChartIndex = 5; // 10 Mai

export const stockBreakdown = [
  { label: "Produits finis", value: 42, color: "#1e40af" },
  { label: "Matières premières", value: 22, color: "rgba(30,64,175,0.8)" },
  { label: "En cours de production", value: 15, color: "rgba(30,64,175,0.6)" },
  { label: "Consommables", value: 11, color: "rgba(30,64,175,0.4)" },
  { label: "Autres", value: 10, color: "rgba(30,64,175,0.25)" },
];

export const stockTotalUnits = "248 500 u";

export const topProducts = [
  { rank: 1, sku: "A123", name: "Smartphone", sales: 25680, change: "+12%" },
  { rank: 2, sku: "B456", name: "Casque audio", sales: 18420, change: "+8%" },
  { rank: 3, sku: "C789", name: "Chaussures", sales: 15230, change: "+5%" },
  { rank: 4, sku: "D012", name: "Sac à dos", sales: 12870, change: "+3%" },
  { rank: 5, sku: "E345", name: "Montre", sales: 9540, change: "+2%" },
];

export const suppliers = [
  { name: "Fournisseur X", onTime: 98, quality: 95, score: 96, level: "good" },
  { name: "Fournisseur Y", onTime: 92, quality: 90, score: 91, level: "good" },
  { name: "Fournisseur Z", onTime: 88, quality: 85, score: 87, level: "warning" },
  { name: "Fournisseur A", onTime: 95, quality: 92, score: 94, level: "good" },
  { name: "Fournisseur B", onTime: 78, quality: 80, score: 79, level: "critical" },
];

export const logisticsFlow = [
  { key: "purchasing", label: "Achats", percent: 98, metric: "12 450 commandes", color: "emerald", icon: "ShoppingCart" },
  { key: "stock", label: "Stock", percent: 92, metric: "248 500 unités", color: "blue", icon: "Package" },
  { key: "warehouse", label: "Entrepôt", percent: 95, metric: "6 entrepôts", color: "cyan", icon: "Warehouse" },
  { key: "transport", label: "Transport", percent: 87, metric: "38 expéditions", color: "violet", icon: "Truck" },
  { key: "delivery", label: "Livraison", percent: 82, metric: "28 livraisons", color: "amber", icon: "PackageCheck" },
];

export const pendingDeliveries = 3;

// Demand forecast — next 4 weeks, 9 buckets (S1..S9)
export const forecastData = [
  { week: "S1", demandePrevue: 14200, ventesEstimees: 12800 },
  { week: "S2", demandePrevue: 15100, ventesEstimees: 13600 },
  { week: "S3", demandePrevue: 13800, ventesEstimees: 12500 },
  { week: "S4", demandePrevue: 16400, ventesEstimees: 14900 },
  { week: "S5", demandePrevue: 17200, ventesEstimees: 15800 },
  { week: "S6", demandePrevue: 16900, ventesEstimees: 15200 },
  { week: "S7", demandePrevue: 18100, ventesEstimees: 16600 },
  { week: "S8", demandePrevue: 19300, ventesEstimees: 17400 },
  { week: "S9", demandePrevue: 18700, ventesEstimees: 17000 },
];

export const aiRecommendations = [
  {
    icon: "PackagePlus",
    color: "blue",
    title: "Augmenter la commande du produit A123",
    subtitle: "+ 18 500 unités (risque de rupture dans 97 jours)",
  },
  {
    icon: "ArrowLeftRight",
    color: "violet",
    title: "Transfert de stock entre entrepôts",
    subtitle: "Casablanca → Rabat (3 200 unités)",
  },
  {
    icon: "Tag",
    color: "emerald",
    title: "Promotion recommandée",
    subtitle: "Produit C789 (-15 % pour booster les ventes)",
  },
];

export const alertsFeed = [
  {
    icon: "AlertOctagon",
    color: "red",
    title: "Risque de rupture",
    detail: "Produit A123 · Stock : 320 unités (seuil : 500)",
    time: "09:24",
  },
  {
    icon: "CalendarClock",
    color: "amber",
    title: "DLC courte",
    detail: "Lot B456 · Expire dans 5 jours",
    time: "08:17",
  },
  {
    icon: "Clock3",
    color: "blue",
    title: "Retard fournisseur",
    detail: "Fournisseur X · Commande #PO-4587 (retard : 3 jours)",
    time: "07:45",
  },
  {
    icon: "Truck",
    color: "emerald",
    title: "Livraison en cours",
    detail: "Commande #LIV-7842 – Livraison prévue aujourd'hui",
    time: "06:32",
  },
  {
    icon: "UserPlus",
    color: "violet",
    title: "Nouvelle commande client",
    detail: "Client : Global Retail – 12 500 unités",
    time: "05:21",
  },
];

export const dailyTasks = [
  { id: "t1", label: "Vérifier la commande #PO-4587", time: "09:00", priority: "high" },
  { id: "t2", label: "Confirmer la livraison #LIV-7842", time: "10:30", priority: null },
  { id: "t3", label: "Analyser la performance fournisseur X", time: "14:00", priority: null },
  { id: "t4", label: "Mettre à jour les prévisions de la demande", time: "16:00", priority: null },
  { id: "t5", label: "Générer le rapport hebdomadaire", time: "17:00", priority: null },
];

export const shipmentsTracking = [
  { ref: "#EXP-7842", route: "Casablanca → Tanger", status: "En cours", statusColor: "emerald", date: "12 Mai" },
  { ref: "#EXP-7841", route: "Casablanca → Rabat", status: "En cours", statusColor: "emerald", date: "12 Mai" },
  { ref: "#EXP-7839", route: "Agadir → Marrakech", status: "En cours", statusColor: "emerald", date: "13 Mai" },
  { ref: "#EXP-7838", route: "Tanger → Paris", status: "En transit", statusColor: "blue", date: "16 Mai" },
  { ref: "#EXP-7837", route: "Fès → Lyon", status: "Préparation", statusColor: "amber", date: "18 Mai" },
];

// ---- Stocks page ----

export const stockStats = [
  {
    key: "skus",
    label: "SKU totaux",
    value: "3 412",
    change: "+2,1 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "Boxes",
    color: "blue",
  },
  {
    key: "low",
    label: "Stock faible",
    value: "18",
    change: "+4",
    changeDirection: "up",
    changeGood: false,
    note: "articles sous seuil",
    icon: "AlertTriangle",
    color: "amber",
    highlight: true,
  },
  {
    key: "value",
    label: "Valeur du stock",
    value: "1,82 M €",
    change: "+5,6 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "Euro",
    color: "violet",
  },
  {
    key: "turnover",
    label: "Taux de rotation",
    value: "6,4x",
    change: "+0,3x",
    changeDirection: "up",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "RefreshCcw",
    color: "cyan",
  },
];

export const stockStatusLabels = { ok: "En stock", low: "Stock faible", critical: "Critique" };

export const stockItems = [
  { sku: "SKU-1042", product: "Film industriel pour palettes", warehouse: "Entrepôt Tanger 2", stock: 84, status: "critical" },
  { sku: "SKU-2291", product: "Boîtes en carton (M)", warehouse: "Entrepôt Casablanca 1", stock: 340, status: "low" },
  { sku: "SKU-3087", product: "Rayonnage en acier", warehouse: "Entrepôt Rabat 1", stock: 1120, status: "ok" },
  { sku: "SKU-4410", product: "Scanners code-barres", warehouse: "Entrepôt Casablanca 1", stock: 56, status: "low" },
  { sku: "SKU-5023", product: "Batteries de chariot élévateur", warehouse: "Entrepôt Marrakech 1", stock: 210, status: "ok" },
  { sku: "SKU-6144", product: "Transpalettes", warehouse: "Entrepôt Tanger 2", stock: 990, status: "ok" },
  { sku: "SKU-7301", product: "Étiquettes RFID", warehouse: "Entrepôt Agadir 1", stock: 42, status: "critical" },
  { sku: "SKU-8156", product: "Housses thermorétractables", warehouse: "Entrepôt Fès 1", stock: 615, status: "ok" },
];

// ---- Entrepôts page ----

export const warehouseStats = [
  {
    key: "total",
    label: "Entrepôts totaux",
    value: "6",
    change: "+1",
    changeDirection: "up",
    changeGood: true,
    note: "vs. trimestre dernier",
    icon: "Warehouse",
    color: "blue",
  },
  {
    key: "utilization",
    label: "Utilisation moyenne",
    value: "78 %",
    change: "+3 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "RefreshCcw",
    color: "cyan",
  },
  {
    key: "staff",
    label: "Personnel actif",
    value: "142",
    change: "+6",
    changeDirection: "up",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "Users",
    color: "violet",
  },
];

export const warehouseStatusLabels = { active: "Actif", maintenance: "Maintenance" };

export const warehousesList = [
  { name: "Entrepôt Casablanca 1", location: "Casablanca", utilization: 86, staff: 42, status: "active" },
  { name: "Entrepôt Tanger 2", location: "Tanger", utilization: 91, staff: 28, status: "active" },
  { name: "Entrepôt Rabat 1", location: "Rabat", utilization: 64, staff: 21, status: "active" },
  { name: "Entrepôt Marrakech 1", location: "Marrakech", utilization: 58, staff: 19, status: "maintenance" },
  { name: "Entrepôt Agadir 1", location: "Agadir", utilization: 73, staff: 17, status: "active" },
  { name: "Entrepôt Fès 1", location: "Fès", utilization: 69, staff: 15, status: "active" },
];

// ---- Achats (Purchasing) page ----

export const purchasingStats = [
  {
    key: "pending",
    label: "Commandes en attente",
    value: "23",
    change: "+5",
    changeDirection: "up",
    changeGood: false,
    note: "à valider",
    icon: "FileClock",
    color: "amber",
    highlight: true,
  },
  {
    key: "spend",
    label: "Achats (30 jours)",
    value: "684 200 €",
    change: "+9,4 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "Euro",
    color: "blue",
  },
  {
    key: "activeSuppliers",
    label: "Fournisseurs actifs",
    value: "56",
    change: "+3",
    changeDirection: "up",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "Users",
    color: "violet",
  },
  {
    key: "leadTime",
    label: "Délai moyen de livraison",
    value: "12,4 j",
    change: "-1,2 j",
    changeDirection: "down",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "Clock3",
    color: "emerald",
  },
];

export const purchaseOrderStatusLabels = {
  pending: "En attente",
  approved: "Validée",
  shipped: "Expédiée",
  received: "Reçue",
};

export const purchaseOrders = [
  { po: "#PO-4587", supplier: "Fournisseur X", amount: "12 400 €", status: "pending", date: "12 Mai 2025" },
  { po: "#PO-4586", supplier: "Fournisseur Y", amount: "8 950 €", status: "approved", date: "11 Mai 2025" },
  { po: "#PO-4584", supplier: "Fournisseur Z", amount: "21 300 €", status: "shipped", date: "9 Mai 2025" },
  { po: "#PO-4581", supplier: "Fournisseur A", amount: "5 620 €", status: "received", date: "6 Mai 2025" },
  { po: "#PO-4579", supplier: "Fournisseur B", amount: "17 080 €", status: "received", date: "3 Mai 2025" },
  { po: "#PO-4575", supplier: "Fournisseur X", amount: "9 740 €", status: "approved", date: "1 Mai 2025" },
];

// ---- Fournisseurs (Suppliers) page ----

export const supplierStats = [
  {
    key: "total",
    label: "Fournisseurs totaux",
    value: "56",
    change: "+3",
    changeDirection: "up",
    changeGood: true,
    note: "vs. trimestre dernier",
    icon: "Users",
    color: "blue",
  },
  {
    key: "avgScore",
    label: "Score moyen",
    value: "88/100",
    change: "+2",
    changeDirection: "up",
    changeGood: true,
    note: "vs. trimestre dernier",
    icon: "ClipboardList",
    color: "violet",
  },
  {
    key: "activeContracts",
    label: "Contrats actifs",
    value: "41",
    change: "+1",
    changeDirection: "up",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "FileClock",
    color: "cyan",
  },
  {
    key: "pendingOrders",
    label: "Commandes en attente",
    value: "14",
    change: "-2",
    changeDirection: "down",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "PackageCheck",
    color: "emerald",
  },
];

export const suppliersDirectory = [
  { name: "Fournisseur X", category: "Emballage", onTime: 98, quality: 95, score: 96, level: "good" },
  { name: "Fournisseur Y", category: "Fret", onTime: 92, quality: 90, score: 91, level: "good" },
  { name: "Fournisseur Z", category: "Équipement", onTime: 88, quality: 85, score: 87, level: "warning" },
  { name: "Fournisseur A", category: "Matières premières", onTime: 95, quality: 92, score: 94, level: "good" },
  { name: "Fournisseur B", category: "Transport", onTime: 78, quality: 80, score: 79, level: "critical" },
  { name: "Fournisseur C", category: "Consommables", onTime: 90, quality: 88, score: 89, level: "good" },
  { name: "Fournisseur D", category: "Emballage", onTime: 84, quality: 86, score: 85, level: "warning" },
  { name: "Fournisseur E", category: "Équipement", onTime: 93, quality: 91, score: 92, level: "good" },
];

// ---- Transport page ----

export const transportStats = [
  {
    key: "active",
    label: "Véhicules actifs",
    value: "38",
    change: "+2",
    changeDirection: "up",
    changeGood: true,
    note: "vs. semaine dernière",
    icon: "Truck",
    color: "blue",
  },
  {
    key: "onTime",
    label: "Taux de ponctualité",
    value: "97,6 %",
    change: "+0,6 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. semaine dernière",
    icon: "Clock3",
    color: "emerald",
  },
  {
    key: "fuel",
    label: "Efficacité carburant",
    value: "8,1 L/100km",
    change: "-0,3",
    changeDirection: "down",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "RefreshCcw",
    color: "cyan",
  },
  {
    key: "avgDelivery",
    label: "Délai moyen de livraison",
    value: "3h 12min",
    change: "-14min",
    changeDirection: "down",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "PackageCheck",
    color: "violet",
  },
];

export const fleetStatusLabels = { transit: "En transit", idle: "Inactif", maintenance: "Maintenance" };

export const fleet = [
  { vehicle: "TRK-104", driver: "Youssef B.", route: "Casablanca → Rabat", eta: "24 min", status: "transit" },
  { vehicle: "TRK-118", driver: "Amina K.", route: "Tanger → Tétouan", eta: "1h 05min", status: "transit" },
  { vehicle: "TRK-092", driver: "Karim L.", route: "Dépôt Marrakech", eta: "—", status: "idle" },
  { vehicle: "TRK-076", driver: "Sara M.", route: "Fès → Meknès", eta: "38 min", status: "transit" },
  { vehicle: "TRK-053", driver: "—", route: "Dépôt Casablanca", eta: "—", status: "maintenance" },
  { vehicle: "TRK-129", driver: "Hicham T.", route: "Agadir → Essaouira", eta: "52 min", status: "transit" },
  { vehicle: "TRK-087", driver: "Nadia R.", route: "Rabat → Kénitra", eta: "19 min", status: "transit" },
  { vehicle: "TRK-061", driver: "Omar F.", route: "Dépôt Tanger", eta: "—", status: "idle" },
];

// ---- Livraisons (Deliveries) page ----

export const deliveryStats = [
  {
    key: "inProgress",
    label: "Livraisons en cours",
    value: "38",
    change: "+6",
    changeDirection: "up",
    changeGood: true,
    note: "vs. hier",
    icon: "Truck",
    color: "blue",
  },
  {
    key: "today",
    label: "Livrées aujourd'hui",
    value: "52",
    change: "+9",
    changeDirection: "up",
    changeGood: true,
    note: "vs. hier",
    icon: "PackageCheck",
    color: "emerald",
  },
  {
    key: "delayed",
    label: "En retard",
    value: "3",
    change: "+1",
    changeDirection: "up",
    changeGood: false,
    note: "nécessitent attention",
    icon: "AlertTriangle",
    color: "amber",
    highlight: true,
  },
  {
    key: "successRate",
    label: "Taux de réussite",
    value: "98,2 %",
    change: "+0,4 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "ClipboardList",
    color: "violet",
  },
];

export const deliveriesFull = [
  { ref: "#EXP-7842", route: "Casablanca → Tanger", status: "En cours", statusColor: "blue", date: "12 Mai" },
  { ref: "#EXP-7841", route: "Casablanca → Rabat", status: "En cours", statusColor: "blue", date: "12 Mai" },
  { ref: "#EXP-7839", route: "Agadir → Marrakech", status: "En cours", statusColor: "blue", date: "13 Mai" },
  { ref: "#EXP-7838", route: "Tanger → Paris", status: "En transit", statusColor: "violet", date: "16 Mai" },
  { ref: "#EXP-7837", route: "Fès → Lyon", status: "Préparation", statusColor: "amber", date: "18 Mai" },
  { ref: "#EXP-7835", route: "Rabat → Kénitra", status: "Livrée", statusColor: "emerald", date: "10 Mai" },
  { ref: "#EXP-7833", route: "Casablanca → Dubaï", status: "Retardée", statusColor: "red", date: "9 Mai" },
  { ref: "#EXP-7830", route: "Marrakech → Agadir", status: "Livrée", statusColor: "emerald", date: "8 Mai" },
];

// ---- Analyses (Analytics) page ----

export const analyticsStats = [
  {
    key: "forecastAccuracy",
    label: "Précision des prévisions IA",
    value: "94,2 %",
    change: "+1,8 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. trimestre dernier",
    icon: "ClipboardList",
    color: "blue",
  },
  {
    key: "margin",
    label: "Marge brute moyenne",
    value: "32,4 %",
    change: "+0,9 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. trimestre dernier",
    icon: "Euro",
    color: "violet",
  },
  {
    key: "serviceRate",
    label: "Taux de service",
    value: "96,8 %",
    change: "+1,2 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. mois dernier",
    icon: "PackageCheck",
    color: "emerald",
  },
  {
    key: "savings",
    label: "Économies générées par l'IA",
    value: "186 400 €",
    change: "+22 %",
    changeDirection: "up",
    changeGood: true,
    note: "cumul annuel",
    icon: "RefreshCcw",
    color: "cyan",
  },
];

// categoryPerformance / analyticsInsights removed (Prompt 21 — business plan
// §11): both are now real props computed by
// App\Services\Geographie\GeographieAnalysisService, see
// App\Http\Controllers\AnalyticsController and resources/js/Pages/Analyses.jsx.

// ---- Prévisions IA page ----

export const forecastPageStats = [
  {
    key: "accuracy",
    label: "Précision globale",
    value: "94,2 %",
    change: "+1,8 %",
    changeDirection: "up",
    changeGood: true,
    note: "vs. trimestre dernier",
    icon: "ClipboardList",
    color: "blue",
  },
  {
    key: "horizon",
    label: "Horizon de prévision",
    value: "12 semaines",
    change: "+2",
    changeDirection: "up",
    changeGood: true,
    note: "vs. version précédente",
    icon: "Clock3",
    color: "violet",
  },
  {
    key: "atRisk",
    label: "Produits à risque de rupture",
    value: "9",
    change: "+2",
    changeDirection: "up",
    changeGood: false,
    note: "nécessitent une action",
    icon: "AlertTriangle",
    color: "amber",
    highlight: true,
  },
  {
    key: "savings",
    label: "Économies potentielles",
    value: "64 800 €",
    change: "+11 %",
    changeDirection: "up",
    changeGood: true,
    note: "si recommandations appliquées",
    icon: "Euro",
    color: "emerald",
  },
];

export const stockoutRisks = [
  { sku: "A123", product: "Smartphone", daysLeft: 6, recommendedQty: 1200 },
  { sku: "C789", product: "Chaussures", daysLeft: 11, recommendedQty: 850 },
  { sku: "F210", product: "Casque Bluetooth", daysLeft: 14, recommendedQty: 600 },
  { sku: "G134", product: "Sac de sport", daysLeft: 18, recommendedQty: 400 },
];

// ---- Rapports page ----

export const reportCategories = [
  { id: "activity", icon: "FileText", title: "Rapport d'activité", description: "Vue d'ensemble des opérations logistiques du mois." },
  { id: "suppliers", icon: "Users", title: "Performance des fournisseurs", description: "Évaluation détaillée de chaque fournisseur." },
  { id: "costs", icon: "Euro", title: "Analyse des coûts", description: "Répartition des coûts transport, stockage et achats." },
  { id: "demand", icon: "ClipboardList", title: "Prévision de la demande", description: "Projection de la demande sur 12 semaines." },
  { id: "executive", icon: "BarChart3", title: "Tableau de bord exécutif", description: "Synthèse destinée à la direction." },
  { id: "delivery", icon: "PackageCheck", title: "Rapport de livraison", description: "Taux de ponctualité et incidents de livraison." },
];

export const recentReports = [
  { name: "Rapport d'activité — Avril 2025", date: "1 Mai 2025", size: "2,4 Mo" },
  { name: "Performance fournisseurs — T1 2025", date: "3 Avr 2025", size: "1,1 Mo" },
  { name: "Analyse des coûts — Mars 2025", date: "1 Avr 2025", size: "890 Ko" },
];

// ---- Paramètres page ----

export const settingsProfile = {
  name: "Aymen bahiaoui",
  email: "aymen.bahiaoui@intelligence-logistique.ma",
  role: "Administrateur",
  company: "Atlas Distribution",
  sector: "Distribution & Logistique",
};

export const settingsIntegrations = [
  { name: "Système ERP", status: "connected" },
  { name: "Gestion d'entrepôt (WMS)", status: "connected" },
  { name: "Logiciel de comptabilité", status: "notConnected" },
  { name: "Plateforme e-commerce", status: "notConnected" },
];
