<?php
// invoice_generator.php - Generar factura formal desde una venta existente
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_permission('sales_pos');

$sale_id = !empty($_GET['sale_id']) ? (int)$_GET['sale_id'] : 0;
if(!$sale_id) {
    header('Location: invoices.php');
    exit;
}

// Obtener datos de la venta
$stmt = $pdo->prepare('
    SELECT s.*, u.full_name as user_name
    FROM sales s
    LEFT JOIN users u ON u.id = s.user_id
    WHERE s.id = ?
    LIMIT 1
');
$stmt->execute([$sale_id]);
$sale = $stmt->fetch();

if(!$sale) {
    header('Location: invoices.php');
    exit;
}

// Verificar si ya tiene factura
$stmt = $pdo->prepare('SELECT id FROM invoices WHERE sale_id = ? LIMIT 1');
$stmt->execute([$sale_id]);
$existingInvoice = $stmt->fetch();

if($existingInvoice) {
    // Redirigir a la factura existente
    header('Location: invoice_print.php?id=' . $existingInvoice['id']);
    exit;
}

// Obtener items de la venta
$stmt = $pdo->prepare('
    SELECT si.*, p.name as product_name, p.code 
    FROM sale_items si 
    JOIN products p ON p.id = si.product_id 
    WHERE si.sale_id = ?
');
$stmt->execute([$sale_id]);
$items = $stmt->fetchAll();

// Obtener clientes para el selector
$stmt = $pdo->query('SELECT id, name, document, email, address, phone FROM clients ORDER BY name');
$clients = $stmt->fetchAll();

// Obtener configuración de impuesto
$stmt = $pdo->prepare('SELECT value FROM settings WHERE `key` = ? LIMIT 1');
$stmt->execute(['tax_percent']);
$taxPercent = $stmt->fetchColumn() ?: '15';

$csrf = csrf_token();
$currSym = currency_symbol();
$currPos = currency_position();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Generar Factura</title>
    <?php echo favicon_tag() ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .invoice-preview {
            background: #fff;
            padding: 2rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-top: 1rem;
        }
        .client-selector {
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 6px;
        }
        .sale-info {
            background: #e3f2fd;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }
        .items-table {
            width: 100%;
            margin-top: 1rem;
        }
        .items-table th {
            background: #f8f9fa;
            padding: 10px;
            text-align: left;
        }
        .items-table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        .totals {
            text-align: right;
            margin-top: 1rem;
            font-size: 1.1rem;
        }
        .totals div {
            margin: 0.5rem 0;
        }
        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }
        .alert-warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="layout">
        <?php include '_sidebar.php'; ?>

        <div class="main-content">
            <div class="top-bar">
                <h2 class="page-title">Generar Factura Formal</h2>
                <div>
                    <a class="btn btn-secondary" href="invoices.php">
                        <i class="bi bi-arrow-left"></i> Volver
                    </a>
                </div>
            </div>

            <div class="content-wrapper">
                <div class="card">
                    <div class="alert alert-warning">
                        <i class="bi bi-info-circle"></i>
                        <strong>Importante:</strong> Esta función genera una factura formal basada en una venta ya existente, 
                        sin duplicar la venta en el sistema. Use esto cuando un cliente solicite factura después de haber realizado la compra.
                    </div>

                    <div class="sale-info">
                        <h4>Información de la Venta</h4>
                        <p><strong>ID Venta:</strong> #<?php echo h($sale['id']) ?></p>
                        <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($sale['created_at'])) ?></p>
                        <p><strong>Cliente Original:</strong> <?php echo h($sale['customer_name'] ?: 'N/A') ?></p>
                        <p><strong>Vendedor:</strong> <?php echo h($sale['user_name']) ?></p>
                        <p><strong>Total:</strong> <?php echo money($sale['total']) ?></p>
                    </div>

                    <form id="invoiceForm" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf ?>">
                        <input type="hidden" name="sale_id" value="<?php echo $sale_id ?>">
                        
                        <div class="client-selector">
                            <h4>Seleccionar Cliente para Factura</h4>
                            <p class="muted">Seleccione el cliente que recibirá la factura formal. Puede ser diferente al nombre en el ticket original.</p>
                            
                            <div style="margin-top:1rem">
                                <label for="client_id">Cliente <span style="color:red">*</span></label>
                                <select name="client_id" id="client_id" required style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px">
                                    <option value="">Seleccione un cliente...</option>
                                    <?php foreach($clients as $client): ?>
                                        <option value="<?php echo $client['id'] ?>" 
                                                data-document="<?php echo h($client['document']) ?>"
                                                data-email="<?php echo h($client['email']) ?>"
                                                data-address="<?php echo h($client['address']) ?>"
                                                data-phone="<?php echo h($client['phone']) ?>">
                                            <?php echo h($client['name']) ?> 
                                            <?php if($client['document']): ?>
                                                - Doc: <?php echo h($client['document']) ?>
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div style="margin-top:0.5rem">
                                    <a href="clients.php" target="_blank" class="btn btn-secondary btn-sm">
                                        <i class="bi bi-plus"></i> Crear nuevo cliente
                                    </a>
                                </div>
                            </div>

                            <div id="clientDetails" style="margin-top:1rem;padding:1rem;background:#fff;border:1px solid #ddd;border-radius:6px;display:none">
                                <h5>Datos del Cliente</h5>
                                <p><strong>Documento:</strong> <span id="detailDocument">-</span></p>
                                <p><strong>Email:</strong> <span id="detailEmail">-</span></p>
                                <p><strong>Dirección:</strong> <span id="detailAddress">-</span></p>
                                <p><strong>Teléfono:</strong> <span id="detailPhone">-</span></p>
                            </div>
                        </div>

                        <div class="invoice-preview">
                            <h4>Vista Previa de la Factura</h4>
                            
                            <table class="items-table">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Producto</th>
                                        <th style="text-align:center">Cantidad</th>
                                        <th style="text-align:right">Precio</th>
                                        <th style="text-align:right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($items as $item): ?>
                                        <tr>
                                            <td><?php echo h($item['code']) ?></td>
                                            <td><?php echo h($item['product_name']) ?></td>
                                            <td style="text-align:center"><?php echo h($item['quantity']) ?></td>
                                            <td style="text-align:right"><?php echo money($item['unit_price']) ?></td>
                                            <td style="text-align:right"><?php echo money($item['subtotal']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>

                            <div class="totals">
                                <?php 
                                $subtotal = $sale['total'] - $sale['tax'];
                                ?>
                                <div><strong>Subtotal:</strong> <?php echo money($subtotal) ?></div>
                                <div><strong>IVA (<?php echo h($taxPercent) ?>%):</strong> <?php echo money($sale['tax']) ?></div>
                                <div style="font-size:1.3rem;color:#28a745"><strong>TOTAL:</strong> <?php echo money($sale['total']) ?></div>
                            </div>
                        </div>

                        <div style="margin-top:2rem;display:flex;gap:1rem;justify-content:flex-end">
                            <a href="invoices.php" class="btn btn-secondary">Cancelar</a>
                            <button type="submit" class="btn" id="btnGenerate">
                                <i class="bi bi-file-earmark-check"></i> Generar Factura
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    const clientSelect = document.getElementById('client_id');
    const clientDetails = document.getElementById('clientDetails');
    
    clientSelect.addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        if(this.value) {
            document.getElementById('detailDocument').textContent = option.dataset.document || '-';
            document.getElementById('detailEmail').textContent = option.dataset.email || '-';
            document.getElementById('detailAddress').textContent = option.dataset.address || '-';
            document.getElementById('detailPhone').textContent = option.dataset.phone || '-';
            clientDetails.style.display = 'block';
        } else {
            clientDetails.style.display = 'none';
        }
    });

    document.getElementById('invoiceForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const clientId = document.getElementById('client_id').value;
        if(!clientId) {
            alert('Por favor seleccione un cliente');
            return;
        }

        const btnGenerate = document.getElementById('btnGenerate');
        btnGenerate.disabled = true;
        btnGenerate.innerHTML = '<i class="bi bi-hourglass-split"></i> Generando...';

        const formData = new FormData(this);
        
        try {
            const res = await fetch('api/invoice_from_sale.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await res.json();
            
            if(data.success) {
                alert('✓ Factura generada exitosamente');
                // Abrir la factura en nueva pestaña
                window.open('invoice_print.php?id=' + data.invoice_id + '&autoprint=1', '_blank');
                // Redirigir a la lista
                window.location.href = 'invoices.php';
            } else {
                alert('Error: ' + (data.message || 'No se pudo generar la factura'));
                btnGenerate.disabled = false;
                btnGenerate.innerHTML = '<i class="bi bi-file-earmark-check"></i> Generar Factura';
            }
        } catch(err) {
            console.error('Error:', err);
            alert('Error de red al generar la factura');
            btnGenerate.disabled = false;
            btnGenerate.innerHTML = '<i class="bi bi-file-earmark-check"></i> Generar Factura';
        }
    });
    </script>
</body>
</html>
