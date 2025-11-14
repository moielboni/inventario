<?php
// public/api/purchases.php - API para crear compras
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();
require_permission('purchases','create');

if($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['success'=>false,'message'=>'Método no permitido']);
$token = $_POST['csrf_token'] ?? '';
if(!verify_csrf($token)) json_response(['success'=>false,'message'=>'Token CSRF inválido']);

$supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
$invoice_number = trim($_POST['invoice_number'] ?? '');
$itemsJson = $_POST['items'] ?? null;
if(!$supplier_id) json_response(['success'=>false,'message'=>'Proveedor requerido']);
if(!$itemsJson) json_response(['success'=>false,'message'=>'Items requeridos']);
$items = json_decode($itemsJson, true);
if(!is_array($items) || count($items)===0) json_response(['success'=>false,'message'=>'Formato de items inválido']);

try{
    $pdo->beginTransaction();
    $user_id = $_SESSION['user_id'];

    // calcular total
    $total = 0.0;
    foreach($items as $it){
        $q = (int)$it['quantity'];
        $c = (float)$it['unit_cost'];
        if($q<=0) throw new Exception('Cantidad inválida');
        $total += round($q * $c, 2);
    }

    // insertar compra
    $ins = $pdo->prepare('INSERT INTO purchases (supplier_id, user_id, invoice_number, total, created_at, notes) VALUES (?,?,?,?,NOW(),?)');
    $ins->execute([$supplier_id, $user_id, $invoice_number, $total, null]);
    $purchase_id = $pdo->lastInsertId();

    $pi = $pdo->prepare('INSERT INTO purchase_items (purchase_id, product_id, quantity, unit_cost, subtotal) VALUES (?,?,?,?,?)');
    // Configurar actualización de costo/stock; si hay margen, también actualizar precio
    $profitMargin = (float) setting('profit_margin_percent', 0);
    $upd = $pdo->prepare('UPDATE products SET stock = stock + ?, cost = ? WHERE id = ?');
    $updWithPrice = $pdo->prepare('UPDATE products SET stock = stock + ?, cost = ?, price = ? WHERE id = ?');

    foreach($items as $it){
        $pid = (int)$it['product_id'];
        $qty = (int)$it['quantity'];
        $unit = (float)$it['unit_cost'];
        $sub = round($qty * $unit, 2);

        // lock row
        $s = $pdo->prepare('SELECT id FROM products WHERE id = ? FOR UPDATE');
        $s->execute([$pid]);
        if(!$s->fetch()) throw new Exception('Producto no existe: ' . $pid);

        $pi->execute([$purchase_id, $pid, $qty, $unit, $sub]);
        // actualizar stock y costo; si hay margen configurado, también recalcular precio de venta
        if($profitMargin > 0){
            $newPrice = round($unit * (1 + ($profitMargin/100.0)), 2);
            $updWithPrice->execute([$qty, $unit, $newPrice, $pid]);
        } else {
            $upd->execute([$qty, $unit, $pid]);
        }
    }

    $pdo->commit();
    json_response(['success'=>true,'message'=>'Compra registrada','id'=>$purchase_id]);

} catch (Exception $e){
    if($pdo->inTransaction()) $pdo->rollBack();
    json_response(['success'=>false,'message'=>$e->getMessage()]);
}
