<?php
// public/api/sales.php - registrar venta
error_reporting(E_ALL);
ini_set('display_errors', '0'); // No mostrar errores en la salida
ini_set('log_errors', '1'); // Registrar errores en el log

require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();
require_permission('sales_pos', 'create');

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    json_response(['success'=>false,'message'=>'Método no permitido']);
}

$token = $_POST['csrf_token'] ?? '';
if(!verify_csrf($token)) json_response(['success'=>false,'message'=>'Token CSRF inválido']);

$itemsJson = $_POST['items'] ?? null;
$customer_name = trim($_POST['customer_name'] ?? 'Cliente');
$customer_document = trim($_POST['customer_document'] ?? '');
$payment_method = trim($_POST['payment_method'] ?? 'Efectivo');
$amount_received = isset($_POST['amount_received']) ? (float)$_POST['amount_received'] : null;
$change_amount = isset($_POST['change_amount']) ? (float)$_POST['change_amount'] : null;

if(!$itemsJson) json_response(['success'=>false,'message'=>'No se recibieron items']);
$items = json_decode($itemsJson, true);
if(!is_array($items) || count($items) === 0) json_response(['success'=>false,'message'=>'Formato de items inválido']);

try{
    // obtener porcentaje de impuesto (15%)
    $stmt = $pdo->prepare('SELECT value FROM settings WHERE `key` = ? LIMIT 1');
    $stmt->execute(['tax_percent']);
    $taxPercent = (float) $stmt->fetchColumn();
    if($taxPercent <= 0) $taxPercent = 15; // Default 15%

    $pdo->beginTransaction();

    // calcular totales y validar stock
    // Los precios vienen CON impuesto del sistema
    $subtotal = 0.0; // suma de precios (subtotal = total)
    $taxDivisor = 1 + ($taxPercent / 100); // 1.15 para 15%
    
    $costMap = [];
    foreach($items as $it){
        $pid = (int)$it['product_id'];
        $qty = (int)$it['quantity'];
        $priceWithTax = (float)$it['unit_price']; // precio CON impuesto
        if($qty <= 0) throw new Exception('Cantidad inválida para producto ' . $pid);

        // verificar stock actual y obtener costo actual del producto (bloqueando la fila)
        $s = $pdo->prepare('SELECT stock, name, cost FROM products WHERE id = ? FOR UPDATE');
        $s->execute([$pid]);
        $row = $s->fetch();
        if(!$row) throw new Exception('Producto no existe: ' . $pid);
        if((int)$row['stock'] < $qty) throw new Exception('Stock insuficiente para: ' . $row['name']);
        $costMap[$pid] = isset($row['cost']) ? (float)$row['cost'] : 0.0;

        // Sumar al subtotal
        $subtotal += $priceWithTax * $qty;
    }

    // Impuesto solo informativo (NO se suma al total)
    $taxBase = round($subtotal / $taxDivisor, 2); // Base imponible
    $tax = round($subtotal - $taxBase, 2); // Impuesto incluido
    $total = $subtotal; // Total = Subtotal (el impuesto NO se suma)

    // insertar venta
    $user_id = $_SESSION['user_id'];
    $ins = $pdo->prepare('INSERT INTO sales (user_id, customer_name, customer_document, total, tax, discount, payment_method, amount_received, change_amount, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())');
    $ins->execute([$user_id, $customer_name, $customer_document, $total, $tax, 0.00, $payment_method, $amount_received, $change_amount, 'completed']);
    $sale_id = $pdo->lastInsertId();

    // detectar si existe columna unit_cost en sale_items
    $hasUnitCost = false;
    try{
        $chk = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'unit_cost'");
        $chk->execute();
        $hasUnitCost = (bool)$chk->fetchColumn();
    } catch(Exception $ie){ $hasUnitCost = false; }

    // insertar items y reducir stock
    if($hasUnitCost){
        $si = $pdo->prepare('INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, unit_cost, subtotal) VALUES (?,?,?,?,?,?)');
    } else {
        $si = $pdo->prepare('INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) VALUES (?,?,?,?,?)');
    }
    $upd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

    foreach($items as $it){
        $pid = (int)$it['product_id'];
        $qty = (int)$it['quantity'];
        $priceWithTax = (float)$it['unit_price'];
        // Guardar precio CON impuesto en la BD (precio del sistema)
        $subt = round($qty * $priceWithTax, 2);
        if($hasUnitCost){
            $unitCostAtSale = isset($costMap[$pid]) ? (float)$costMap[$pid] : 0.0;
            $si->execute([$sale_id, $pid, $qty, $priceWithTax, $unitCostAtSale, $subt]);
        } else {
            $si->execute([$sale_id, $pid, $qty, $priceWithTax, $subt]);
        }
        $upd->execute([$qty, $pid]);
    }

    $pdo->commit();
    json_response(['success'=>true,'message'=>'Venta registrada','id'=>$sale_id]);

} catch (Exception $e){
    if($pdo->inTransaction()) $pdo->rollBack();
    json_response(['success'=>false,'message' => $e->getMessage()]);
}
