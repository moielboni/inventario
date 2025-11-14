<?php
// public/purchase_receipt.php - comprobante de compra imprimible
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();

$id = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
if(!$id){ echo 'ID de compra requerido'; exit; }

$stmt = $pdo->prepare('SELECT p.*, s.name AS supplier_name, u.full_name AS user_name FROM purchases p LEFT JOIN suppliers s ON p.supplier_id = s.id LEFT JOIN users u ON p.user_id = u.id WHERE p.id = ? LIMIT 1');
$stmt->execute([$id]);
$pur = $stmt->fetch();
if(!$pur){ echo 'Compra no encontrada'; exit; }

$itst = $pdo->prepare('SELECT pi.*, pr.name AS product_name FROM purchase_items pi JOIN products pr ON pr.id = pi.product_id WHERE pi.purchase_id = ?');
$itst->execute([$id]);
$items = $itst->fetchAll();

$st = $pdo->prepare('SELECT value FROM settings WHERE `key` = ? LIMIT 1');
$st->execute(['company_name']); $company = $st->fetchColumn() ?: 'Mi Empresa';
$st->execute(['company_logo']); $logo = $st->fetchColumn();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Comprobante compra #<?php echo $pur['id'] ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>.receipt{max-width:640px;margin:24px auto;padding:16px;border:1px solid #eee}</style>
</head>
<body>
  <div class="receipt card">
    <?php if(!empty($logo) && file_exists(__DIR__ . '/uploads/' . $logo)): ?>
      <div><img src="uploads/<?php echo h($logo) ?>" style="max-height:64px"></div>
    <?php endif; ?>
    <h3><?php echo h($company) ?></h3>
    <div class="muted">Comprobante de compra</div>
    <hr>
    <div>Compra: <strong>#<?php echo $pur['id'] ?></strong></div>
    <div>Fecha: <?php echo $pur['created_at'] ?></div>
    <div>Proveedor: <?php echo h($pur['supplier_name']) ?></div>
    <div>Factura: <?php echo h($pur['invoice_number']) ?></div>
    <hr>
    <table class="table"><thead><tr><th>Producto</th><th>Cant</th><th>Unit</th><th>Sub</th></tr></thead><tbody>
    <?php foreach($items as $it): ?>
      <tr><td><?php echo h($it['product_name']) ?></td><td><?php echo $it['quantity'] ?></td><td><?php echo money($it['unit_cost']) ?></td><td><?php echo money($it['subtotal']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <hr>
  <div style="text-align:right"><strong>Total: <?php echo money($pur['total']) ?></strong></div>
    <div style="margin-top:12px;text-align:center"><button onclick="window.print()" class="btn">Imprimir</button> <a href="purchases.php" class="btn">Volver</a></div>
  </div>
</body>
</html>