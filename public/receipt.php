<?php
// public/receipt.php - mostrar comprobante imprimible
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();

$id = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
if(!$id){ echo 'ID de venta requerido'; exit; }

// obtener venta
$stmt = $pdo->prepare('SELECT s.*, u.full_name AS user_name FROM sales s LEFT JOIN users u ON u.id = s.user_id WHERE s.id = ? LIMIT 1');
$stmt->execute([$id]);
$sale = $stmt->fetch();
if(!$sale){ echo 'Venta no encontrada'; exit; }

// items
$itst = $pdo->prepare('SELECT si.*, p.name AS product_name FROM sale_items si JOIN products p ON p.id = si.product_id WHERE si.sale_id = ?');
$itst->execute([$id]);
$items = $itst->fetchAll();

// company
$st = $pdo->prepare('SELECT value FROM settings WHERE `key` = ? LIMIT 1');
$st->execute(['company_name']); $company = $st->fetchColumn() ?: 'Mi Empresa';
$st->execute(['company_logo']); $logo = $st->fetchColumn();
$st->execute(['company_phone']); $phone = $st->fetchColumn() ?: '';
$st->execute(['company_address']); $address = $st->fetchColumn() ?: '';
$st->execute(['tax_percent']); $taxPercent = $st->fetchColumn() ?: '15';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Ticket #<?php echo str_pad($sale['id'], 8, '0', STR_PAD_LEFT) ?></title>
    <link rel="stylesheet" href="assets/css/ticket.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+39&display=swap" rel="stylesheet">
</head>
<body>
    <div class="no-print" style="position:fixed;top:20px;right:20px;z-index:999;">
        <button onclick="window.print()" class="btn">
            <i class="bi bi-printer"></i> Imprimir
        </button>
        <a href="javascript:history.back()" class="btn btn-secondary">Volver</a>
    </div>

    <div class="ticket-wrapper">
        <div class="ticket-header">
            <p class="ticket-company"><?php echo h($company) ?></p>
            <?php if(!empty($phone)): ?><small>Tel: <?php echo h($phone) ?></small><?php endif; ?>
            <small><?php echo h($address) ?></small>
        </div>

        <div class="ticket-details">
            <table width="100%">
                <tr>
                    <td>Ticket #:</td>
                    <td><?php echo str_pad($sale['id'], 8, '0', STR_PAD_LEFT) ?></td>
                </tr>
                <tr>
                    <td>Fecha:</td>
                    <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])) ?></td>
                </tr>
                <tr>
                    <td>Cliente:</td>
                    <td><?php echo h($sale['customer_name']) ?></td>
                </tr>
                <?php if(!empty($sale['customer_document'])): ?>
                <tr>
                    <td>RTN:</td>
                    <td><?php echo h($sale['customer_document']) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td>Vendedor:</td>
                    <td><?php echo h($sale['user_name']) ?></td>
                </tr>
            </table>
        </div>

        <table class="ticket-table">
            <thead>
                <tr>
                    <th>Cant</th>
                    <th>Producto</th>
                    <th class="amount">P.U.</th>
                    <th class="amount">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                <tr>
                    <td><?php echo $item['quantity'] ?></td>
                    <td><?php echo h($item['product_name']) ?></td>
                    <td class="amount"><?php echo money($item['unit_price']) ?></td>
                    <td class="amount"><?php echo money($item['subtotal']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="ticket-total">
            <table width="100%">
                <tr>
                    <td>Subtotal:</td>
                    <td class="amount"><?php echo money(((float)$sale['total'] - (float)$sale['tax'])) ?></td>
                </tr>
                <tr style="font-size:12px;color:#666">
                    <td>Impuesto (<?php echo h($taxPercent) ?>%):</td>
                    <td class="amount"><?php echo money($sale['tax']) ?></td>
                </tr>
                <?php if(!empty($sale['discount']) && $sale['discount'] > 0): ?>
                <tr>
                    <td>Descuento:</td>
                    <td class="amount"><?php echo money($sale['discount']) ?></td>
                </tr>
                <?php endif; ?>
                <tr style="border-top:2px solid #000">
                    <td><strong>TOTAL:</strong></td>
                    <td class="amount"><strong><?php echo money($sale['total']) ?></strong></td>
                </tr>
                <tr>
                    <td>Forma de pago:</td>
                    <td class="amount"><?php echo h($sale['payment_method']) ?></td>
                </tr>
                <?php if(!empty($sale['amount_received']) && $sale['amount_received'] > 0): ?>
                <tr>
                    <td>Recibido:</td>
                    <td class="amount"><?php echo money($sale['amount_received']) ?></td>
                </tr>
                <?php if(!empty($sale['change_amount']) && $sale['change_amount'] > 0): ?>
                <tr>
                    <td><strong>Cambio:</strong></td>
                    <td class="amount"><strong><?php echo money($sale['change_amount']) ?></strong></td>
                </tr>
                <?php endif; ?>
                <?php endif; ?>
            </table>
        </div>

        <div class="ticket-footer">
            <p>¡Gracias por su compra!</p>
            <?php if(!empty($sale['customer_document'])): ?>
            <p>RUC/DNI: <?php echo h($sale['customer_document']) ?></p>
            <?php endif; ?>
        </div>

        <div class="ticket-barcode">
            <div style="font-family: 'Libre Barcode 39', cursive;">
                *<?php echo str_pad($sale['id'], 8, '0', STR_PAD_LEFT) ?>*
            </div>
            <small><?php echo date('Y-m-d H:i:s', strtotime($sale['created_at'])) ?></small>
        </div>
    </div>
    
    <script>
    // Auto-print cuando se abre la página
    window.onload = function() {
        if (window.location.search.includes('autoprint')) {
            window.print();
        }
    }
    </script>
</body>
</html>