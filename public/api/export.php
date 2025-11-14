<?php
// public/api/export.php - export CSV simple
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();

$type = $_GET['type'] ?? '';
$filename = 'export_' . $type . '_' . date('Ymd_His') . '.csv';
$rows = [];

if($type === 'daily'){
    $stmt = $pdo->prepare("SELECT DATE(created_at) AS label, SUM(total) AS total FROM sales WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY DATE(created_at) ORDER BY DATE(created_at)");
    $stmt->execute(); $rows = $stmt->fetchAll();
    $headers = ['date','total'];
}
elseif($type === 'top_products'){
    $limit = !empty($_GET['limit']) ? (int)$_GET['limit'] : 100;
    $stmt = $pdo->prepare("SELECT p.code,p.name, SUM(si.quantity) AS total_sold, SUM(si.subtotal) AS revenue FROM sale_items si JOIN products p ON p.id = si.product_id GROUP BY p.id, p.code, p.name ORDER BY total_sold DESC LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT); $stmt->execute(); $rows = $stmt->fetchAll();
    $headers = ['code','name','total_sold','revenue'];
}
elseif($type === 'low_stock'){
    $stmt = $pdo->query('SELECT code,name,stock,stock_min FROM low_stock_products'); $rows = $stmt->fetchAll(); $headers = ['code','name','stock','stock_min'];
} else {
    json_response(['success'=>false,'message'=>'Tipo no soportado']);
}

// output CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
$out = fopen('php://output', 'w');
// BOM for Excel
fwrite($out, "\xEF\xBB\xBF");
// headers
fputcsv($out, $headers);
foreach($rows as $r) fputcsv($out, $r);
fclose($out);
exit;
