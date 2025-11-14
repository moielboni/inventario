<?php
// public/purchases.php - listado de compras
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
$config = require __DIR__ . '/../config.php';

// simple listado
$stmt = $pdo->query('SELECT p.id, p.invoice_number, p.total, p.created_at, s.name AS supplier_name, u.full_name AS user_name FROM purchases p LEFT JOIN suppliers s ON p.supplier_id = s.id LEFT JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 200');
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Compras</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title">Compras</h2>
        <div>
          <?php if(check_permission('purchases','create')): ?>
            <a class="btn" href="purchase_form.php">Nueva compra</a>
          <?php endif; ?>
          <a class="btn" href="index.php">Volver</a>
        </div>
      </div>

      <div class="content-wrapper">
        <div class="card">
        <table class="table"><thead><tr><th>#</th><th>Proveedor</th><th>Factura</th><th>Total</th><th>Fecha</th><th>Usuario</th><th></th></tr></thead><tbody>
        <?php if(!$rows): ?>
          <tr><td colspan="7">No hay compras registradas</td></tr>
        <?php else: foreach($rows as $r): ?>
          <tr>
            <td><?php echo $r['id'] ?></td>
            <td><?php echo h($r['supplier_name']) ?></td>
            <td><?php echo h($r['invoice_number']) ?></td>
            <td><?php echo money($r['total']) ?></td>
            <td><?php echo $r['created_at'] ?></td>
            <td><?php echo h($r['user_name']) ?></td>
            <td><a href="purchase_receipt.php?id=<?php echo $r['id'] ?>">Ver</a></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody></table>
      </div>
  </div>
</body>
</html>