<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();
require_permission('sales_pos');

$q = $_GET['q'] ?? '';
if(empty($q)) {
    json_response(['success' => true, 'data' => []]);
}

// Buscar clientes por nombre o documento
$stmt = $pdo->prepare("
    SELECT id, name, document, email, phone 
    FROM clients 
    WHERE name LIKE ? OR document LIKE ? 
    ORDER BY name 
    LIMIT 10
");

$param = "%$q%";
$stmt->execute([$param, $param]);
$clients = $stmt->fetchAll();

json_response(['success' => true, 'data' => $clients]);