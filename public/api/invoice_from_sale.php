<?php
// api/invoice_from_sale.php - Generar factura desde venta existente sin duplicar venta
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();
require_permission('sales_pos');

if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Método no permitido']);
}

$token = $_POST['csrf_token'] ?? '';
if(!verify_csrf($token)){
    json_response(['success' => false, 'message' => 'Token CSRF inválido']);
}

$sale_id = (int)($_POST['sale_id'] ?? 0);
$client_id = (int)($_POST['client_id'] ?? 0);

if($sale_id <= 0) {
    json_response(['success' => false, 'message' => 'ID de venta inválido']);
}

if($client_id <= 0) {
    json_response(['success' => false, 'message' => 'Debe seleccionar un cliente']);
}

try {
    $pdo->beginTransaction();

    // Verificar que la venta existe
    $stmt = $pdo->prepare('SELECT id, total, tax FROM sales WHERE id = ? LIMIT 1');
    $stmt->execute([$sale_id]);
    $sale = $stmt->fetch();
    
    if(!$sale) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Venta no encontrada']);
    }

    // Verificar si ya existe factura para esta venta
    $stmt = $pdo->prepare('SELECT id FROM invoices WHERE sale_id = ? LIMIT 1');
    $stmt->execute([$sale_id]);
    $existing = $stmt->fetch();
    
    if($existing) {
        $pdo->rollBack();
        json_response([
            'success' => false, 
            'message' => 'Esta venta ya tiene una factura asociada',
            'invoice_id' => $existing['id']
        ]);
    }

    // Verificar que el cliente existe
    $stmt = $pdo->prepare('SELECT id FROM clients WHERE id = ? LIMIT 1');
    $stmt->execute([$client_id]);
    if(!$stmt->fetch()) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Cliente no encontrado']);
    }

    // Generar número de factura
    $stmt = $pdo->query('SELECT MAX(CAST(SUBSTRING(invoice_number, 5) AS UNSIGNED)) as max_num FROM invoices WHERE invoice_number LIKE "FAC-%"');
    $row = $stmt->fetch();
    $nextNum = ($row && $row['max_num']) ? ((int)$row['max_num'] + 1) : 1;
    $invoiceNumber = 'FAC-' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);

    // Crear la factura
    $stmt = $pdo->prepare('
        INSERT INTO invoices (invoice_number, sale_id, client_id, user_id, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ');
    $stmt->execute([
        $invoiceNumber,
        $sale_id,
        $client_id,
        $_SESSION['user_id']
    ]);

    $invoice_id = $pdo->lastInsertId();

    // Log de la acción
    if(class_exists('Logger')) {
        $logger = new Logger($pdo, $_SESSION['user_id']);
        $logger->log('invoice_from_sale', json_encode([
            'invoice_id' => $invoice_id,
            'invoice_number' => $invoiceNumber,
            'sale_id' => $sale_id,
            'client_id' => $client_id,
            'total' => $sale['total']
        ]));
    }

    $pdo->commit();

    json_response([
        'success' => true,
        'message' => 'Factura generada exitosamente',
        'invoice_id' => $invoice_id,
        'invoice_number' => $invoiceNumber
    ]);

} catch(Exception $e) {
    $pdo->rollBack();
    error_log('Error al generar factura desde venta: ' . $e->getMessage());
    json_response([
        'success' => false, 
        'message' => 'Error al generar la factura: ' . $e->getMessage()
    ]);
}
