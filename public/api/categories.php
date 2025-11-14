<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    require_permission('categories', 'view');
} else {
    require_permission('categories', 'edit');
}

$stmt = $pdo->query('SELECT id, name FROM categories ORDER BY name');
$rows = $stmt->fetchAll();
json_response(['success' => true, 'data' => $rows]);
