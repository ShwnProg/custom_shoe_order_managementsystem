<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $currentUser
 */
$inventoryCanMove = CatalogAccess::allowed($conn, (int) $currentUser['user_id']);
$inventoryBase = ($currentUser['role'] ?? '') === 'staff' ? app_url('views/staff/workspace.php') : app_url('views/admin/customization-requests.php');
$inventoryView = (($section ?? 'inventory') === 'template_inventory' || ($_GET['source'] ?? '') === 'templates') ? 'template_inventory' : 'inventory';
$stockSource = $inventoryView === 'template_inventory' ? 'templates' : 'ready';
$inventoryUrl = $inventoryBase . '?view=' . $inventoryView;
$inventoryError = null;
$stockSearch = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 100)) : '';
$stockFilter = in_array($_GET['stock'] ?? '', ['low', 'out'], true) ? $_GET['stock'] : 'all';
$focusProduct = filter_var($_GET['focus_product'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$focusColor = filter_var($_GET['focus_color'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$focusTemplate = filter_var($_GET['focus_template'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$inventoryTab = ($_GET['tab'] ?? 'stock') === 'history' ? 'history' : 'stock';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$inventoryCanMove) {
        http_response_code(403);
        exit('Active Admin or Staff access is required to adjust stock.');
    }
    try {
        if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            http_response_code(403);
            throw new DomainException('This form expired. Reload before changing stock.');
        }
        $isTemplateMove = ($_POST['item_type'] ?? '') === 'template';
        if ($isTemplateMove) {
            (new TemplateInventory($conn))->move((int) $currentUser['user_id'], $_POST);
            $redirectTemplate = (int) ($_POST['template_id'] ?? $focusTemplate);
            request_flash('3D template stock movement recorded. Available quantities are up to date.');
            $redirectParams = ['view' => 'template_inventory', 'q' => $stockSearch, 'stock' => $stockFilter, 'ip' => max(1, min(10000, (int) ($_GET['ip'] ?? 1)))];
            if ($redirectTemplate > 0) {
                $redirectParams['focus_template'] = $redirectTemplate;
            }
            header('Location: ' . catalog_workspace_url($redirectParams), true, 303);
            exit;
        }
        (new Inventory($conn))->move((int) $currentUser['user_id'], $_POST);
        request_flash('Stock movement recorded. Available quantities are up to date.');
        $redirectParams = ['view' => 'inventory', 'q' => $stockSearch, 'stock' => $stockFilter, 'ip' => max(1, min(10000, (int) ($_GET['ip'] ?? 1))), 'focus_product' => $focusProduct, 'focus_color' => $focusColor];
        header('Location: ' . catalog_workspace_url($redirectParams), true, 303);
        exit;
    } catch (DomainException $e) {
        $inventoryError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Inventory adjustment: ' . $e->getMessage());
        $inventoryError = 'Stock could not be updated. Reload to check its status before retrying.';
    }
}

$stockPage = max(1, min(10000, (int) ($_GET['ip'] ?? 1)));
$historyPage = max(1, min(10000, (int) ($_GET['hp'] ?? 1)));
$inventoryOps = new AdminOperations($conn);
$joins = ' FROM product_variants v JOIN products p ON p.id=v.product_id JOIN product_colors c ON c.id=v.color_id JOIN sizes s ON s.id=v.size_id';
$where = 'p.deleted_at IS NULL AND v.deleted_at IS NULL';
$args = [];
if ($stockSearch !== '') {
    $where .= " AND LOCATE(?,CONCAT_WS(' ',p.name,c.name,s.eu_size,v.sku))>0";
    $args[] = $stockSearch;
}
if ($stockFilter === 'low') {
    $where .= ' AND v.stock_quantity BETWEEN 1 AND 5';
}
if ($stockFilter === 'out') {
    $where .= ' AND v.stock_quantity=0';
}

$stockCount = 0;
$stockProductCount = 0;
$focusStock = null;
$stockRows = [];
$stockProducts = [];
$stockPhotos = [];
$readySummary = ['variants' => 0, 'quantity' => 0, 'empty_count' => 0];

if ($stockSource !== 'templates') {
    $stockCount = (int) $inventoryOps->query('SELECT COUNT(*)' . $joins . ' WHERE ' . $where, $args)->fetchColumn();
    $stockProductCount = (int) $inventoryOps->query('SELECT COUNT(DISTINCT p.id)' . $joins . ' WHERE ' . $where, $args)->fetchColumn();
    $focusStock = $focusProduct ? $inventoryOps->query('SELECT p.id,p.name,c.id AS color_id,c.name AS color' . $joins . ' WHERE ' . $where . ' AND p.id=? AND (?=0 OR c.id=?) ORDER BY c.name LIMIT 1', array_merge($args, [$focusProduct, $focusColor, $focusColor]))->fetch(PDO::FETCH_ASSOC) : null;
    if ($focusStock && !isset($_GET['ip'])) {
        $before = (int) $inventoryOps->query('SELECT COUNT(DISTINCT p.id)' . $joins . ' WHERE ' . $where . ' AND (p.name<? OR (p.name=? AND p.id<?))', array_merge($args, [$focusStock['name'], $focusStock['name'], $focusProduct]))->fetchColumn();
        $stockPage = (int) floor($before / 6) + 1;
    }
    $stockPage = min($stockPage, max(1, (int) ceil($stockProductCount / 6)));
    $offset = ($stockPage - 1) * 6;
    $stockProductIds = $inventoryOps->query('SELECT p.id' . $joins . ' WHERE ' . $where . ' GROUP BY p.id,p.name ORDER BY p.name,p.id LIMIT 6 OFFSET ' . $offset, $args)->fetchAll(PDO::FETCH_COLUMN);
    $stockRows = $stockProductIds ? $inventoryOps->query('SELECT v.*,p.name,p.is_active,c.name AS color,c.swatch_hex,s.eu_size' . $joins . ' WHERE ' . $where . ' AND p.id IN (' . implode(',', array_fill(0, count($stockProductIds), '?')) . ') ORDER BY p.name,p.id,c.name,s.eu_size', array_merge($args, $stockProductIds))->fetchAll(PDO::FETCH_ASSOC) : [];
    foreach ($stockRows as $row) {
        $stockProducts[$row['product_id']]['name'] = $row['name'];
        $stockProducts[$row['product_id']]['colors'][$row['color_id']][] = $row;
    }
    foreach ($stockProductIds as $productId) {
        foreach ((new ProductVariants($conn))->colors((int) $productId) as $color) {
            $stockPhotos[$color['id']] = $color;
        }
    }
    $readySummary = $inventoryOps->query('SELECT COUNT(*) AS variants,COALESCE(SUM(v.stock_quantity),0) AS quantity,COALESCE(SUM(v.stock_quantity=0),0) AS empty_count' . $joins . ' WHERE ' . $where, $args)->fetch(PDO::FETCH_ASSOC) ?: $readySummary;
}

// 3D Template Inventory
$templateInventoryReady = TemplateInventory::installed($conn);
$studioTemplatesAll = $templateInventoryReady ? (StudioCatalog::catalog()['templates'] ?? []) : [];
$studioTemplateNames = [];
foreach ($studioTemplatesAll as $st) {
    $studioTemplateNames[(int) $st['id']] = (string) ($st['name'] ?? ('Template #' . (int) $st['id']));
}
$templateStockGroups = [];
$templateSummary = ['variants' => 0, 'quantity' => 0, 'empty_count' => 0];
$focusTemplateData = null;

if ($templateInventoryReady && $stockSource !== 'ready') {
    $needle = mb_strtolower($stockSearch);
    foreach ($studioTemplatesAll as $st) {
        $tplId = (int) $st['id'];
        $tplName = (string) ($st['name'] ?? '');
        $tplCat = (string) ($st['category'] ?? '3D Template');
        $matchedSizes = [];
        foreach ($st['sizes'] ?? [] as $sizeRow) {
            $eu = (int) $sizeRow['value'];
            $qty = (int) ($sizeRow['stock'] ?? 0);
            if ($stockFilter === 'low' && ($qty < 1 || $qty > 5)) {
                continue;
            }
            if ($stockFilter === 'out' && $qty !== 0) {
                continue;
            }
            if ($needle !== '') {
                $haystack = mb_strtolower($tplName . ' ' . $tplCat . ' 3d template ' . $eu . ' size ' . $eu);
                if (mb_strpos($haystack, $needle) === false) {
                    continue;
                }
            }
            $matchedSizes[] = ['eu_size' => $eu, 'stock_quantity' => $qty];
            $templateSummary['variants']++;
            $templateSummary['quantity'] += $qty;
            if ($qty === 0) {
                $templateSummary['empty_count']++;
            }
        }
        if ($matchedSizes) {
            $group = [
                'id' => $tplId,
                'name' => $tplName,
                'category' => $tplCat,
                'preview' => (string) ($st['preview'] ?? Catalog::PLACEHOLDER),
                'availableForNew' => (bool) ($st['availableForNew'] ?? true),
                'sizes' => $matchedSizes,
            ];
            $templateStockGroups[$tplId] = $group;
            if ($focusTemplate === $tplId) {
                $focusTemplateData = $group;
            }
        }
    }
}

$stockSummary = $stockSource === 'templates'
    ? [
        'variants' => (int) $templateSummary['variants'],
        'quantity' => (int) $templateSummary['quantity'],
        'empty_count' => (int) $templateSummary['empty_count'],
    ]
    : [
        'variants' => (int) $readySummary['variants'],
        'quantity' => (int) $readySummary['quantity'],
        'empty_count' => (int) $readySummary['empty_count'],
    ];

$selectedId = $inventoryCanMove ? (int) ($inventoryError && ($_POST['item_type'] ?? '') !== 'template' ? ($_POST['variant_id'] ?? 0) : ($_GET['variant'] ?? 0)) : 0;
$selectedStock = $selectedId ? $inventoryOps->query('SELECT v.*,p.name,c.name AS color,s.eu_size' . $joins . ' WHERE v.id=? AND p.deleted_at IS NULL AND v.deleted_at IS NULL', [$selectedId])->fetch(PDO::FETCH_ASSOC) : null;
$stockDirection = ($inventoryError ? ($_POST['direction'] ?? 'in') : ($_GET['direction'] ?? 'in')) === 'out' ? 'out' : 'in';
if ($selectedStock) {
    if ((int) $selectedStock['stock_quantity'] === 0) {
        $stockDirection = 'in';
    } elseif ((int) $selectedStock['stock_quantity'] >= 99999) {
        $stockDirection = 'out';
    }
}

$historyRows = [];
$historyCount = 0;
$hasReadyHistory = Inventory::installed($conn) && $stockSource !== 'templates';
$hasTemplateHistory = $templateInventoryReady && $stockSource !== 'ready';
if ($hasReadyHistory || $hasTemplateHistory) {
    $parts = [];
    $unionArgs = [];
    if ($hasReadyHistory) {
        $readyHistWhere = $stockSearch !== '' ? " WHERE LOCATE(?,CONCAT_WS(' ',p.name,c.name,s.eu_size,v.sku,m.reason))>0" : '';
        $parts[] = "SELECT 'ready' AS item_type, m.id, m.created_at, m.actor_id, m.source, m.before_quantity, m.after_quantity, m.reason, m.order_kind, m.order_id, p.name, c.name AS color, s.eu_size, 0 AS template_id, u.firstname, u.lastname FROM inventory_movements m JOIN product_variants v ON v.id=m.variant_id JOIN products p ON p.id=v.product_id JOIN product_colors c ON c.id=v.color_id JOIN sizes s ON s.id=v.size_id LEFT JOIN users u ON u.user_id=m.actor_id" . $readyHistWhere;
        if ($stockSearch !== '') {
            $unionArgs[] = $stockSearch;
        }
    }
    if ($hasTemplateHistory) {
        $caseParts = [];
        foreach ($studioTemplateNames as $tid => $tname) {
            $caseParts[] = 'WHEN ' . (int) $tid . ' THEN ' . $conn->quote($tname);
        }
        $tplNameSql = $caseParts ? ('CASE tm.template_id ' . implode(' ', $caseParts) . " ELSE CONCAT('3D Template #', tm.template_id) END") : "CONCAT('3D Template #', tm.template_id)";
        $tplHistWhere = $stockSearch !== '' ? " WHERE LOCATE(?,CONCAT_WS(' ',($tplNameSql),'3D Template',tm.eu_size,tm.reason))>0" : '';
        $parts[] = "SELECT 'template' AS item_type, tm.id, tm.created_at, tm.actor_id, tm.source, tm.before_quantity, tm.after_quantity, tm.reason, tm.order_kind, tm.order_id, ($tplNameSql) AS name, '3D Template' AS color, tm.eu_size, tm.template_id, u.firstname, u.lastname FROM template_inventory_movements tm LEFT JOIN users u ON u.user_id=tm.actor_id" . $tplHistWhere;
        if ($stockSearch !== '') {
            $unionArgs[] = $stockSearch;
        }
    }
    $unionSql = '(' . implode(' UNION ALL ', $parts) . ') AS combined_movements';
    $historyCount = (int) $inventoryOps->query('SELECT COUNT(*) FROM ' . $unionSql, $unionArgs)->fetchColumn();
    $historyPage = min($historyPage, max(1, (int) ceil($historyCount / 20)));
    $historyOffset = ($historyPage - 1) * 20;
    $historyRows = $inventoryOps->query('SELECT * FROM ' . $unionSql . ' ORDER BY created_at DESC, id DESC LIMIT 20 OFFSET ' . $historyOffset, $unionArgs)->fetchAll(PDO::FETCH_ASSOC);
}

$stockLink = static function (array $extra = []) use ($inventoryBase, $inventoryView, $stockSearch, $stockFilter, $inventoryTab, $stockPage, $focusProduct, $focusColor, $focusTemplate): string {
    $view = $extra['view'] ?? $inventoryView;
    $params = ['view' => $view] + $extra + [
        'q' => $stockSearch,
        'stock' => $stockFilter,
        'tab' => $inventoryTab,
        'ip' => $stockPage,
    ];
    if ($view === 'template_inventory') {
        $ft = $extra['focus_template'] ?? $focusTemplate;
        if ($ft) {
            $params['focus_template'] = $ft;
        } else {
            unset($params['focus_template']);
        }
        unset($params['focus_product'], $params['focus_color']);
    } else {
        $params += ['focus_product' => $focusProduct, 'focus_color' => $focusColor];
        unset($params['focus_template']);
    }
    return $inventoryBase . '?' . http_build_query($params);
};

// Explicit input scope shared by Admin and Staff.
$inventoryViewModel = [
    'conn' => $conn,
    'currentUser' => $currentUser,
    'focusProduct' => $focusProduct,
    'focusStock' => $focusStock,
    'focusTemplate' => $focusTemplate,
    'focusTemplateData' => $focusTemplateData,
    'historyCount' => $historyCount,
    'historyPage' => $historyPage,
    'historyRows' => $historyRows,
    'inventoryCanMove' => $inventoryCanMove,
    'inventoryError' => $inventoryError,
    'inventoryOps' => $inventoryOps,
    'inventoryTab' => $inventoryTab,
    'inventoryUrl' => $inventoryUrl,
    'inventoryView' => $inventoryView,
    'selectedId' => $selectedId,
    'selectedStock' => $selectedStock,
    'stockCount' => $stockCount,
    'stockDirection' => $stockDirection,
    'stockFilter' => $stockFilter,
    'stockLink' => $stockLink,
    'stockPage' => $stockPage,
    'stockPhotos' => $stockPhotos,
    'stockProductCount' => $stockProductCount,
    'stockProducts' => $stockProducts,
    'stockRows' => $stockRows,
    'stockSearch' => $stockSearch,
    'stockSource' => $stockSource,
    'stockSummary' => $stockSummary,
    'templateInventoryReady' => $templateInventoryReady,
    'templateStockGroups' => $templateStockGroups,
    'templateSummary' => $templateSummary,
];
