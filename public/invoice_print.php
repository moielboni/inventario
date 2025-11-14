<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_permission('sales_pos');

$id = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
if(!$id) { 
    echo 'ID de factura requerido'; 
    exit; 
}

// Obtener datos de la factura
$stmt = $pdo->prepare('
    SELECT 
        i.*,
        s.total,
        s.tax,
        c.name as client_name,
        c.document,
        c.email,
        c.address,
        c.phone,
        u.full_name as user_name
    FROM invoices i
    JOIN sales s ON s.id = i.sale_id
    JOIN clients c ON c.id = i.client_id
    LEFT JOIN users u ON u.id = i.user_id
    WHERE i.id = ?
    LIMIT 1
');
$stmt->execute([$id]);
$inv = $stmt->fetch();
if(!$inv) { 
    echo 'Factura no encontrada'; 
    exit; 
}

// Obtener items de la venta
$stmt = $pdo->prepare('
    SELECT si.*, p.name as product_name, p.code 
    FROM sale_items si 
    JOIN products p ON p.id = si.product_id 
    WHERE si.sale_id = ?
');
$stmt->execute([$inv['sale_id']]);
$items = $stmt->fetchAll();

// Datos de la empresa
$st = $pdo->prepare('SELECT `key`, value FROM settings WHERE `key` IN (?,?,?,?,?,?) LIMIT 6');
$st->execute(['company_name', 'company_address', 'company_phone', 'company_tax_id', 'company_logo', 'tax_percent']);
$company_settings = [];
while($row = $st->fetch()){
    $company_settings[$row['key']] = $row['value'];
}
$company = $company_settings['company_name'] ?? 'Mi Empresa';
$address = $company_settings['company_address'] ?? '';
$phone = $company_settings['company_phone'] ?? '';
$tax_id = $company_settings['company_tax_id'] ?? '';
$logo = $company_settings['company_logo'] ?? '';
$taxPercent = $company_settings['tax_percent'] ?? '15';

// Auto-print si se solicita
$autoprint = !empty($_GET['autoprint']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Factura #<?php echo h($inv['invoice_number']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
        .invoice-box { max-width: 800px; margin: auto; padding: 30px; border: 1px solid #eee; box-shadow: 0 0 10px rgba(0,0,0,.15); }
        .title { font-size: 28px; font-weight: bold; margin-bottom: 20px; color: #333; }
        .header { margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-start; }
        .company { font-size: 16px; }
    .company-logo { max-width: 250px; max-height: 140px; object-fit: contain; }
        .client-info { margin: 20px 0; padding: 10px; background: #f8f8f8; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f8f8; }
        .totals { margin-top: 20px; text-align: right; }
        .totals div { margin: 5px 0; }
        @media print {
            body { padding: 0; }
            .invoice-box { border: none; box-shadow: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body<?php if($autoprint) echo ' onload="window.print()"' ?>>
    <div class="no-print" style="margin-bottom:20px">
        <button onclick="window.print()">Imprimir</button>
        <button onclick="closeInvoiceTab()">Cerrar</button>
    </div>

    <div class="invoice-box">
        <div class="title">FACTURA</div>
        
        <div class="header">
            <div class="company">
                <?php $hasLogo = (!empty($logo) && file_exists(__DIR__ . '/uploads/' . $logo)); ?>
                <?php if(!$hasLogo): ?>
                    <strong><?php echo h($company) ?></strong><br>
                <?php endif; ?>
                <?php if($address): ?>
                    <?php echo h($address) ?><br>
                <?php endif; ?>
                <?php if($phone): ?>
                    Tel: <?php echo h($phone) ?><br>
                <?php endif; ?>
                <?php if($tax_id): ?>
                    NIT: <?php echo h($tax_id) ?>
                <?php endif; ?>
            </div>
            <?php if($hasLogo): ?>
                <img src="uploads/<?php echo h($logo) ?>" alt="<?php echo h($company) ?>" class="company-logo">
            <?php endif; ?>
        </div>

        <div style="margin-bottom:20px">
            <strong>Factura #:</strong> <?php echo h($inv['invoice_number']) ?><br>
            <strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($inv['created_at'])) ?>
        </div>

        <div class="client-info">
            <strong>Cliente:</strong> <?php echo h($inv['client_name']) ?>
            <?php if($inv['document']): ?>
                <br><strong>RTN:</strong> <?php echo h($inv['document']) ?>
            <?php endif; ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $it): ?>
                <tr>
                    <td><?php echo h($it['code']) ?></td>
                    <td><?php echo h($it['product_name']) ?></td>
                    <td><?php echo h($it['quantity']) ?></td>
                    <td><?php echo money($it['unit_price']) ?></td>
                    <td><?php echo money($it['quantity'] * $it['unit_price']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals">
            <div><strong>Subtotal:</strong> <?php echo money(((float)$inv['total'] - (float)$inv['tax'])) ?></div>
            <div style="font-size:13px;color:#666"><strong>Impuesto (<?php echo h($taxPercent) ?>%):</strong> <?php echo money($inv['tax']) ?></div>
            <div style="font-size:18px">
                <strong>Total:</strong> <?php echo money(((float)$inv['total'] - (float)$inv['tax'])) ?>
            </div>
        </div>

        <div style="margin-top:40px;font-size:12px;color:#666;text-align:center">
            Factura generada por: <?php echo h($inv['user_name']) ?>
        </div>
    </div>
    <script>
    function closeInvoiceTab(){
        // Intento principal: cerrar la pestaña
        window.close();
        // Intento alterno: forzar cierre en mismo contexto
        setTimeout(function(){
            try { window.open('', '_self').close(); } catch(e) {}
        }, 80);
        // Último recurso: volver atrás si el navegador bloquea el cierre
        setTimeout(function(){ history.back(); }, 250);
    }
    </script>
</body>
</html>