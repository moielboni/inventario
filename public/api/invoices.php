<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();
require_permission('sales_pos');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if(!verify_csrf($token)) {
        json_response(['success' => false, 'message' => 'Token CSRF inválido']);
    }

    $sale_id = !empty($_POST['sale_id']) ? (int)$_POST['sale_id'] : null;
    $client_id = !empty($_POST['client_id']) ? (int)$_POST['client_id'] : null;
    $invoice_number = trim($_POST['invoice_number'] ?? '');
    
    if (!$sale_id || !$client_id || !$invoice_number) {
        json_response(['success' => false, 'message' => 'Datos incompletos']);
    }

    try {
        $pdo->beginTransaction();

        // Verificar que la venta existe y no tiene factura
        $stmt = $pdo->prepare('SELECT id FROM sales WHERE id = ? AND invoice_id IS NULL LIMIT 1');
        $stmt->execute([$sale_id]);
        if (!$stmt->fetch()) {
            throw new Exception('Venta no encontrada o ya tiene factura asociada');
        }

        // Crear factura
        $stmt = $pdo->prepare('INSERT INTO invoices (invoice_number, sale_id, client_id, user_id, created_at) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute([$invoice_number, $sale_id, $client_id, $_SESSION['user_id']]);
        $invoice_id = $pdo->lastInsertId();

        // Actualizar venta con la referencia a la factura
        $stmt = $pdo->prepare('UPDATE sales SET invoice_id = ? WHERE id = ?');
        $stmt->execute([$invoice_id, $sale_id]);

        $pdo->commit();
        json_response(['success' => true, 'id' => $invoice_id]);

    } catch (Exception $e) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => $e->getMessage()]);
    }
}

// GET - listar facturas
if ($method === 'GET') {
    $client = isset($_GET['client']) ? trim($_GET['client']) : '';
    $seller = isset($_GET['seller']) ? trim($_GET['seller']) : '';
    $date   = isset($_GET['date']) ? trim($_GET['date']) : '';
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 20;
    if ($perPage < 5) $perPage = 5;
    if ($perPage > 100) $perPage = 100;

    $baseFrom = ' FROM invoices i
        JOIN sales s ON s.id = i.sale_id
        JOIN clients c ON c.id = i.client_id
        LEFT JOIN users u ON u.id = i.user_id
        WHERE 1=1';
    $where = '';
    $params = [];

    // Si no es admin, solo ver sus propias facturas
    if (!is_admin()) {
        $where .= ' AND i.user_id = ?';
        $params[] = $_SESSION['user_id'];
    }

    if ($client !== '') {
        $where .= ' AND c.name LIKE ?';
        $params[] = '%' . $client . '%';
    }
    if ($seller !== '') {
        $where .= ' AND u.full_name LIKE ?';
        $params[] = '%' . $seller . '%';
    }
    if ($date !== '') {
        // Filtra por fecha exacta (YYYY-MM-DD) sobre i.created_at
        $where .= ' AND DATE(i.created_at) = ?';
        $params[] = $date;
    }

    // Total
    $countSql = 'SELECT COUNT(*)' . $baseFrom . $where;
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $totalPages = (int)max(1, ceil($total / $perPage));
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $perPage;

    // Data page
    $dataSql = 'SELECT 
            i.id,
            i.invoice_number,
            i.created_at,
            s.total,
            c.name as client_name,
            c.document,
            u.full_name as user_name' .
            $baseFrom . $where . ' ORDER BY i.created_at DESC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;
    $stmt = $pdo->prepare($dataSql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $meta = [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages,
        'has_prev' => $page > 1,
        'has_next' => $page < $totalPages,
    ];

    json_response(['success' => true, 'data' => $rows, 'meta' => $meta]);
}