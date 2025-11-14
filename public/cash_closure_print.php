<?php
// public/cash_closure_print.php - Reporte imprimible de cierre de caja
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_admin();

$id = (int)($_GET['id'] ?? 0);
if($id <= 0) die('ID inválido');

$config = require __DIR__ . '/../config.php';

// Obtener datos del cierre
$sql = "SELECT c.*, u.full_name, u.username 
        FROM cash_closures c
        LEFT JOIN users u ON c.user_id = u.id
        WHERE c.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$closure = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$closure) die('Cierre no encontrado');

// Obtener ventas del día
$sqlSales = "SELECT id, customer_name, total, payment_method, created_at 
             FROM sales 
             WHERE DATE(created_at) = ?
             ORDER BY created_at ASC";
$stmtSales = $pdo->prepare($sqlSales);
$stmtSales->execute([$closure['closure_date']]);
$sales = $stmtSales->fetchAll(PDO::FETCH_ASSOC);

// Obtener egresos del día
$sqlExpenses = "SELECT id, description, amount, payment_method, created_at 
                FROM expenses 
                WHERE date = ?
                ORDER BY created_at ASC";
$stmtExpenses = $pdo->prepare($sqlExpenses);
$stmtExpenses->execute([$closure['closure_date']]);
$expenses = $stmtExpenses->fetchAll(PDO::FETCH_ASSOC);

$currSym = currency_symbol();
$currPos = currency_position();

function fmt($n, $sym, $pos){ 
  $v = number_format($n, 2, '.', ','); 
  return ($pos === 'right') ? ($v . ' ' . $sym) : ($sym . $v); 
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Cierre de Caja - <?php echo date('d/m/Y', strtotime($closure['closure_date'])) ?></title>
  <style>
    body { font-family: Arial, sans-serif; margin: 20px; color: #333; }
    .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 20px; }
    .header h1 { margin: 0; font-size: 24px; }
    .header p { margin: 5px 0; color: #666; }
    .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 25px; }
    .info-box { padding: 12px; border: 1px solid #ddd; border-radius: 6px; background: #f8f9fa; }
    .info-box strong { display: block; margin-bottom: 5px; color: #495057; font-size: 13px; }
    .info-box .value { font-size: 18px; font-weight: 700; }
    .summary-box { padding: 15px; background: #e7f3ff; border-left: 4px solid #0d6efd; margin-bottom: 20px; border-radius: 4px; }
    .summary-box h3 { margin: 0 0 10px 0; font-size: 16px; color: #0d6efd; }
    .difference-box { padding: 15px; margin-bottom: 20px; border-radius: 4px; text-align: center; }
    .difference-box.positive { background: #d4edda; border: 2px solid #28a745; color: #155724; }
    .difference-box.negative { background: #f8d7da; border: 2px solid #dc3545; color: #721c24; }
    .difference-box.zero { background: #d1ecf1; border: 2px solid #17a2b8; color: #0c5460; }
    .difference-box h3 { margin: 0 0 10px 0; font-size: 14px; }
    .difference-box .amount { font-size: 28px; font-weight: 700; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 25px; font-size: 13px; }
    table caption { font-weight: 700; text-align: left; margin-bottom: 10px; font-size: 15px; color: #495057; }
    th { background: #495057; color: white; padding: 10px; text-align: left; }
    td { padding: 8px; border-bottom: 1px solid #dee2e6; }
    tr:hover { background: #f8f9fa; }
    .total-row { font-weight: 700; background: #e9ecef; }
    .notes { padding: 15px; background: #fff3cd; border-left: 4px solid #ffc107; margin-bottom: 20px; border-radius: 4px; }
    .notes strong { display: block; margin-bottom: 5px; }
    .footer { margin-top: 40px; padding-top: 20px; border-top: 2px solid #333; text-align: center; color: #666; font-size: 12px; }
    @media print {
      body { margin: 0; }
      .no-print { display: none; }
    }
  </style>
</head>
<body>
  <div class="no-print" style="margin-bottom:20px;text-align:right">
    <button onclick="window.print()" style="padding:10px 20px;background:#0d6efd;color:white;border:none;border-radius:6px;cursor:pointer;font-size:14px">
      <strong>🖨️ Imprimir / Guardar PDF</strong>
    </button>
    <button onclick="window.close()" style="padding:10px 20px;background:#6c757d;color:white;border:none;border-radius:6px;cursor:pointer;margin-left:10px;font-size:14px">
      Cerrar
    </button>
  </div>

  <div class="header">
    <h1>REPORTE DE CIERRE DE CAJA</h1>
    <p><strong>Fecha:</strong> <?php echo date('l, d \d\e F \d\e Y', strtotime($closure['closure_date'])) ?></p>
    <p><strong>Cierre realizado por:</strong> <?php echo htmlspecialchars($closure['full_name'] ?: $closure['username']) ?></p>
    <p style="font-size:12px"><strong>Generado:</strong> <?php echo date('d/m/Y H:i:s', strtotime($closure['created_at'])) ?></p>
  </div>

  <div class="summary-box">
    <h3>📊 Resumen del Día</h3>
    <div class="info-grid">
      <div class="info-box">
        <strong>Total de Ventas</strong>
        <div class="value" style="color:#0d6efd"><?php echo fmt($closure['total_sales'], $currSym, $currPos) ?></div>
        <small><?php echo $closure['sales_count'] ?> venta<?php echo $closure['sales_count']!=1?'s':'' ?></small>
      </div>
      <div class="info-box">
        <strong>Ventas en Efectivo</strong>
        <div class="value" style="color:#28a745"><?php echo fmt($closure['cash_sales'], $currSym, $currPos) ?></div>
      </div>
      <div class="info-box">
        <strong>Ventas con Tarjeta</strong>
        <div class="value" style="color:#e68a00"><?php echo fmt($closure['card_sales'], $currSym, $currPos) ?></div>
      </div>
      <div class="info-box">
        <strong>Transferencias</strong>
        <div class="value" style="color:#6f42c1"><?php echo fmt($closure['transfer_sales'], $currSym, $currPos) ?></div>
      </div>
    </div>
  </div>

  <div class="info-grid">
    <div class="info-box" style="background:#d4edda;border-color:#28a745">
      <strong>💵 Efectivo Esperado en Caja</strong>
      <div class="value" style="color:#28a745"><?php echo fmt($closure['expected_cash'], $currSym, $currPos) ?></div>
    </div>
    <div class="info-box" style="background:#fff3cd;border-color:#ffc107">
      <strong>💰 Efectivo Real Contado</strong>
      <div class="value" style="color:#e68a00"><?php echo fmt($closure['actual_cash'], $currSym, $currPos) ?></div>
    </div>
  </div>

  <?php 
  $diff = (float)$closure['difference'];
  $diffClass = $diff === 0 ? 'zero' : ($diff > 0 ? 'positive' : 'negative');
  $diffLabel = $diff === 0 ? '✅ CUADRADO' : ($diff > 0 ? '📈 SOBRANTE' : '📉 FALTANTE');
  ?>
  <div class="difference-box <?php echo $diffClass ?>">
    <h3><?php echo $diffLabel ?></h3>
    <div class="amount"><?php echo fmt(abs($diff), $currSym, $currPos) ?></div>
  </div>

  <?php if($closure['total_expenses'] > 0): ?>
  <div class="info-box" style="background:#f8d7da;border-color:#dc3545;margin-bottom:20px">
    <strong>📤 Total de Egresos del Día</strong>
    <div class="value" style="color:#dc3545"><?php echo fmt($closure['total_expenses'], $currSym, $currPos) ?></div>
  </div>
  <?php endif; ?>

  <?php if(!empty($closure['notes'])): ?>
  <div class="notes">
    <strong>📝 Notas y Observaciones:</strong>
    <p style="margin:0"><?php echo nl2br(htmlspecialchars($closure['notes'])) ?></p>
  </div>
  <?php endif; ?>

  <?php if(count($sales) > 0): ?>
  <table>
    <caption>🧾 Detalle de Ventas (<?php echo count($sales) ?>)</caption>
    <thead>
      <tr>
        <th>ID</th>
        <th>Hora</th>
        <th>Cliente</th>
        <th>Método</th>
        <th style="text-align:right">Total</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($sales as $sale): ?>
      <tr>
        <td><?php echo $sale['id'] ?></td>
        <td><?php echo date('H:i:s', strtotime($sale['created_at'])) ?></td>
        <td><?php echo htmlspecialchars($sale['customer_name']) ?></td>
        <td><?php echo $sale['payment_method'] ?></td>
        <td style="text-align:right"><?php echo fmt($sale['total'], $currSym, $currPos) ?></td>
      </tr>
      <?php endforeach; ?>
      <tr class="total-row">
        <td colspan="4" style="text-align:right">TOTAL:</td>
        <td style="text-align:right"><?php echo fmt($closure['total_sales'], $currSym, $currPos) ?></td>
      </tr>
    </tbody>
  </table>
  <?php endif; ?>

  <?php if(count($expenses) > 0): ?>
  <table>
    <caption>📤 Detalle de Egresos (<?php echo count($expenses) ?>)</caption>
    <thead>
      <tr>
        <th>ID</th>
        <th>Hora</th>
        <th>Descripción</th>
        <th>Método</th>
        <th style="text-align:right">Monto</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($expenses as $exp): ?>
      <tr>
        <td><?php echo $exp['id'] ?></td>
        <td><?php echo date('H:i:s', strtotime($exp['created_at'])) ?></td>
        <td><?php echo htmlspecialchars($exp['description']) ?></td>
        <td><?php echo $exp['payment_method'] ?></td>
        <td style="text-align:right;color:#dc3545"><?php echo fmt($exp['amount'], $currSym, $currPos) ?></td>
      </tr>
      <?php endforeach; ?>
      <tr class="total-row">
        <td colspan="4" style="text-align:right">TOTAL EGRESOS:</td>
        <td style="text-align:right;color:#dc3545"><?php echo fmt($closure['total_expenses'], $currSym, $currPos) ?></td>
      </tr>
    </tbody>
  </table>
  <?php endif; ?>

  <div class="footer">
    <p><strong>Sistema de Gestión de Inventario</strong></p>
    <p>Reporte generado automáticamente el <?php echo date('d/m/Y \a \l\a\s H:i:s') ?></p>
    <p style="margin-top:15px">_______________________________</p>
    <p>Firma del Responsable</p>
  </div>
</body>
</html>
