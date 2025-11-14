<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();
require_permission('sales_pos', 'view');

$date = $_GET['date'] ?? '';
$client = $_GET['client'] ?? '';
$seller = $_GET['seller'] ?? '';

// paginación
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = (int)($_GET['per_page'] ?? 20);
if($perPage < 1) $perPage = 20; if($perPage > 100) $perPage = 100;
$offset = ($page - 1) * $perPage;

// filtros comunes
$where = ' WHERE 1=1';
$wparams = [];

// Si no es admin, solo ver sus propias ventas
if(!is_admin()) {
    $where .= ' AND s.user_id = ?';
    $wparams[] = $_SESSION['user_id'];
}
if(!empty($date)) { $where .= ' AND DATE(s.created_at) = ?'; $wparams[] = $date; }
if(!empty($client)) { 
    $where .= ' AND (s.customer_name LIKE ? OR c.name LIKE ?)'; 
    $wparams[] = '%'.$client.'%'; 
    $wparams[] = '%'.$client.'%'; 
}
if(!empty($seller)) { $where .= ' AND u.full_name LIKE ?'; $wparams[] = '%'.$seller.'%'; }

// total de registros
$countSql = 'SELECT COUNT(*) FROM sales s 
    LEFT JOIN users u ON u.id = s.user_id 
    LEFT JOIN invoices i ON i.id = s.invoice_id
    LEFT JOIN clients c ON c.id = i.client_id' . $where;
$cst = $pdo->prepare($countSql);
$cst->execute($wparams);
$total = (int)$cst->fetchColumn();

// suma de totales (para mostrar cuando hay filtros)
$sumSql = 'SELECT COALESCE(SUM(s.total),0) FROM sales s 
    LEFT JOIN users u ON u.id = s.user_id
    LEFT JOIN invoices i ON i.id = s.invoice_id
    LEFT JOIN clients c ON c.id = i.client_id' . $where;
$sst = $pdo->prepare($sumSql);
$sst->execute($wparams);
$sumTotal = (float)$sst->fetchColumn();

// datos paginados
$dataSql = 'SELECT 
    s.id,
    s.customer_name,
    s.customer_document,
    s.total,
    s.tax,
    s.payment_method,
    s.created_at,
    u.full_name as user_name,
    c.name as client_name,
    c.document as document,
    i.id as invoice_id,
    CASE WHEN i.id IS NOT NULL THEN 1 ELSE 0 END as has_invoice
FROM sales s
LEFT JOIN users u ON u.id = s.user_id
LEFT JOIN invoices i ON i.sale_id = s.id
LEFT JOIN clients c ON c.id = i.client_id' . $where . ' ORDER BY s.created_at DESC LIMIT ? OFFSET ?';

$dparams = $wparams;
$dparams[] = $perPage;
$dparams[] = $offset;

$stmt = $pdo->prepare($dataSql);
$stmt->execute($dparams);
$sales = $stmt->fetchAll();

$totalPages = (int)ceil($total / $perPage);
$filtersApplied = (!empty($date) || !empty($client) || !empty($seller));

json_response([
    'success' => true,
    'data' => $sales,
    'meta' => [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages,
        'has_next' => $page < $totalPages,
        'has_prev' => $page > 1,
        'sum_total' => $sumTotal,
        'filters_applied' => $filtersApplied
    ]
]);
