<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();

header('Content-Type: application/json; charset=utf-8');

$search = trim($_GET['q'] ?? '');
if(!$search) {
    echo json_encode([]);
    exit;
}

// Buscar por código o nombre
$stmt = $pdo->prepare("
    SELECT id, code, name, price, stock, 
           CASE 
             WHEN code = ? THEN 1
             WHEN code LIKE ? THEN 2
             WHEN name LIKE ? THEN 3
             ELSE 4
           END AS relevance
    FROM products 
    WHERE (code LIKE ? OR name LIKE ?) 
    AND is_active = 1
    ORDER BY relevance, name
    LIMIT 10
");

$params = [
    $search,                    // código exacto
    "$search%",                // código comienza con
    "%$search%",               // nombre contiene
    "%$search%",              // para la cláusula WHERE
    "%$search%"               // para la cláusula WHERE
];

$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($products);