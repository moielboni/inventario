<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_permission('sales_pos');
$csrf = csrf_token();
$isAdmin = is_admin();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Facturas</title>
  <?php echo favicon_tag() ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="layout">
        <?php include '_sidebar.php'; ?>

        <div class="main-content">
            <div class="top-bar">
                <h2 class="page-title">Facturas <?php if(!$isAdmin) echo '<span class="muted" style="font-size:0.9rem">(Mis facturas)</span>'; ?></h2>
                <div>
                    <a class="btn" href="sales_pos.php">Punto de Venta</a>
                </div>
            </div>

            <div class="content-wrapper">
                <div class="card">
                    <div style="display:flex;gap:8px;margin-bottom:1rem;flex-wrap:wrap">
                        <input type="date" id="filterDate" placeholder="Fecha" style="padding:8px;border:1px solid #ddd;border-radius:6px">
                        <input type="text" id="filterClient" placeholder="Cliente" style="padding:8px;border:1px solid #ddd;border-radius:6px;flex:1;min-width:200px">
                        <?php if($isAdmin): ?>
                        <input type="text" id="filterSeller" placeholder="Vendedor" style="padding:8px;border:1px solid #ddd;border-radius:6px;flex:1;min-width:200px">
                        <?php endif; ?>
                        <button id="btnFilter" class="btn">Filtrar</button>
                        <button id="btnClear" class="btn btn-secondary">Limpiar</button>
                    </div>
                                                            <div id="tableWrap">Cargando...</div>
                                                            <div id="invPagination" style="margin-top:0.5rem;display:flex;gap:8px;align-items:center;justify-content:flex-end;flex-wrap:wrap">
                                                                <div style="margin-right:auto;display:flex;align-items:center;gap:6px">
                                                                    <label for="invPerPage" class="muted">Resultados por página:</label>
                                                                    <select id="invPerPage" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd">
                                                                        <option value="10">10</option>
                                                                        <option value="20" selected>20</option>
                                                                        <option value="50">50</option>
                                                                        <option value="100">100</option>
                                                                    </select>
                                                                </div>
                                            <button id="invPrev" class="btn btn-secondary btn-sm">Anterior</button>
                                            <span id="invPageMeta" class="muted"></span>
                                            <button id="invNext" class="btn btn-secondary btn-sm">Siguiente</button>
                                        </div>
                </div>

                <!-- Tabla de Ventas -->
                <div class="card" style="margin-top:1.5rem">
                    <h3 style="margin:0 0 1rem 0">Ventas <?php if(!$isAdmin) echo '<span class="muted" style="font-size:0.9rem">(Mis ventas)</span>'; ?></h3>
                    <div style="display:flex;gap:8px;margin-bottom:1rem;flex-wrap:wrap">
                        <input type="date" id="filterSalesDate" placeholder="Fecha" style="padding:8px;border:1px solid #ddd;border-radius:6px">
                        <input type="text" id="filterSalesClient" placeholder="Cliente" style="padding:8px;border:1px solid #ddd;border-radius:6px;flex:1;min-width:200px">
                        <?php if($isAdmin): ?>
                        <input type="text" id="filterSalesSeller" placeholder="Vendedor" style="padding:8px;border:1px solid #ddd;border-radius:6px;flex:1;min-width:200px">
                        <?php endif; ?>
                        <button id="btnSalesFilter" class="btn">Filtrar</button>
                        <button id="btnSalesClear" class="btn btn-secondary">Limpiar</button>
                    </div>
                    <div id="salesTableWrap">Cargando...</div>
                    <div id="salesPagination" style="margin-top:0.5rem;display:flex;gap:8px;align-items:center;justify-content:flex-end;flex-wrap:wrap">
                        <div style="margin-right:auto;display:flex;align-items:center;gap:6px">
                            <label for="salesPerPage" class="muted">Resultados por página:</label>
                            <select id="salesPerPage" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd">
                                <option value="10">10</option>
                                <option value="20" selected>20</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                        <button id="salesPrev" class="btn btn-secondary btn-sm">Anterior</button>
                        <span id="salesPageMeta" class="muted"></span>
                        <button id="salesNext" class="btn btn-secondary btn-sm">Siguiente</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
const apiInvoices = 'api/invoices.php';
const CURRENCY = { symbol: <?php echo json_encode(currency_symbol(), JSON_UNESCAPED_UNICODE); ?>, position: <?php echo json_encode(currency_position(), JSON_UNESCAPED_UNICODE); ?> };
const IS_ADMIN = <?php echo json_encode($isAdmin); ?>;

function fmtCurrency(n){ const num = Number(n)||0; const v = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); return (CURRENCY.position==='right') ? (v + ' ' + CURRENCY.symbol) : (CURRENCY.symbol + v); }

let currentFilters = {};
let currentPage = 1;
let currentPerPage = 20;
let lastMeta = null;

let currentSalesFilters = {};
let currentSalesPage = 1;
let currentSalesPerPage = 20;
let lastSalesMeta = null;

async function loadInvoices(filters = {}, page = 1) {
    const params = new URLSearchParams({...filters, page, per_page: currentPerPage});
    const url = params.toString() ? `${apiInvoices}?${params.toString()}` : apiInvoices;
    const res = await fetch(url, {headers:{'X-Requested-With':'XMLHttpRequest'}});
    const data = await res.json();
    if (!data.success) {
        document.getElementById('tableWrap').innerHTML = '<div style="color:red">Error al cargar facturas</div>';
        return;
    }
    lastMeta = data.meta || null;
    renderInvoices(data.data);
    updateInvPagination(lastMeta);
}

function renderInvoices(invoices) {
    if (!invoices.length) {
        document.getElementById('tableWrap').innerHTML = '<div class="muted">No hay facturas registradas</div>';
        return;
    }

    let html = `
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Número</th>
                <th>Cliente</th>
                <th>Total</th>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
    `;

    invoices.forEach(inv => {
        html += `
        <tr>
            <td>${inv.id}</td>
            <td>${inv.invoice_number}</td>
            <td>${inv.client_name}<br><small class="muted">Doc: ${inv.document || ''}</small></td>
            <td>${fmtCurrency(inv.total)}</td>
            <td>${new Date(inv.created_at).toLocaleString()}</td>
            <td>${inv.user_name}</td>
            <td>
                <a href="invoice_print.php?id=${inv.id}" target="_blank">
                    <i class="bi bi-printer"></i> Imprimir
                </a>
            </td>
        </tr>
        `;
    });

    html += '</tbody></table>';
    document.getElementById('tableWrap').innerHTML = html;
}

document.getElementById('btnFilter').addEventListener('click', ()=>{
    const date = document.getElementById('filterDate').value;
    const client = document.getElementById('filterClient').value.trim();
    const sellerEl = document.getElementById('filterSeller');
    const seller = sellerEl ? sellerEl.value.trim() : '';
    currentFilters = {};
    if(date) currentFilters.date = date;
    if(client) currentFilters.client = client;
    if(seller) currentFilters.seller = seller;
        currentPage = 1;
        loadInvoices(currentFilters, currentPage);
});

document.getElementById('btnClear').addEventListener('click', ()=>{
    document.getElementById('filterDate').value = '';
    document.getElementById('filterClient').value = '';
    const sellerEl = document.getElementById('filterSeller');
    if(sellerEl) sellerEl.value = '';
    currentFilters = {};
        currentPage = 1;
        loadInvoices({}, currentPage);
});

function updateInvPagination(meta){
    const prevBtn = document.getElementById('invPrev');
    const nextBtn = document.getElementById('invNext');
    const pageMeta = document.getElementById('invPageMeta');
    if(!meta){
        if(pageMeta) pageMeta.textContent = '';
        if(prevBtn) prevBtn.disabled = true;
        if(nextBtn) nextBtn.disabled = true;
        return;
    }
    if(pageMeta) pageMeta.textContent = `Página ${meta.page} de ${Math.max(1, meta.total_pages || 1)} • ${meta.total || 0} resultado(s)`;
    if(prevBtn) prevBtn.disabled = !meta.has_prev;
    if(nextBtn) nextBtn.disabled = !meta.has_next;
}

document.getElementById('invPrev').addEventListener('click', ()=>{
    if(lastMeta && lastMeta.has_prev){
        currentPage = Math.max(1, (lastMeta.page || 1) - 1);
        loadInvoices(currentFilters, currentPage);
    }
});

document.getElementById('invNext').addEventListener('click', ()=>{
    if(lastMeta && lastMeta.has_next){
        currentPage = (lastMeta.page || 1) + 1;
        loadInvoices(currentFilters, currentPage);
    }
});

    document.getElementById('invPerPage').addEventListener('change', (e)=>{
        const val = parseInt(e.target.value, 10) || 20;
        currentPerPage = val;
        currentPage = 1;
        loadInvoices(currentFilters, currentPage);
    });

// Cargar facturas al inicio
loadInvoices({}, currentPage);

// ============ SALES TABLE ============

async function loadSales(filters = {}, page = 1) {
    const params = new URLSearchParams({...filters, page, per_page: currentSalesPerPage});
    const url = `api/sales_list.php?${params.toString()}`;
    const res = await fetch(url, {headers:{'X-Requested-With':'XMLHttpRequest'}});
    const data = await res.json();
    if (!data.success) {
        document.getElementById('salesTableWrap').innerHTML = '<div style="color:red">Error al cargar ventas</div>';
        return;
    }
    lastSalesMeta = data.meta || null;
    renderSales(data.data || []);
    updateSalesPagination(lastSalesMeta);
}

function renderSales(sales) {
    if (!sales || sales.length === 0) {
        document.getElementById('salesTableWrap').innerHTML = '<p class="muted">No se encontraron ventas.</p>';
        return;
    }

    let html = `
        <table class="table-modern">
        <thead>
            <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>Total</th>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
    `;

    sales.forEach(sale => {
        const clientDisplay = sale.client_name || sale.customer_name || 'N/A';
        const docDisplay = sale.document || sale.customer_document || '';
        const hasInvoice = sale.has_invoice || false;
        
        html += `
        <tr>
            <td>${sale.id}</td>
            <td>${clientDisplay}${docDisplay ? '<br><small class="muted">Doc: '+docDisplay+'</small>' : ''}</td>
            <td>${fmtCurrency(sale.total)}</td>
            <td>${new Date(sale.created_at).toLocaleString()}</td>
            <td>${sale.user_name}</td>
            <td style="white-space:nowrap">
                <a href="receipt.php?id=${sale.id}" target="_blank" title="Ver Recibo">
                    <i class="bi bi-receipt"></i>
                </a>
                ${hasInvoice 
                    ? `<a href="invoice_print.php?id=${sale.invoice_id}" target="_blank" style="margin-left:8px;color:#28a745" title="Ver Factura">
                        <i class="bi bi-file-earmark-text-fill"></i>
                    </a>`
                    : `<a href="invoice_generator.php?sale_id=${sale.id}" style="margin-left:8px;color:#007bff" title="Generar Factura">
                        <i class="bi bi-file-earmark-plus"></i>
                    </a>`
                }
            </td>
        </tr>
        `;
    });

    html += '</tbody></table>';
    document.getElementById('salesTableWrap').innerHTML = html;
}

function updateSalesPagination(meta) {
    const prevBtn = document.getElementById('salesPrev');
    const nextBtn = document.getElementById('salesNext');
    const pageMeta = document.getElementById('salesPageMeta');
    if (!meta) {
        if (pageMeta) pageMeta.textContent = '';
        if (prevBtn) prevBtn.disabled = true;
        if (nextBtn) nextBtn.disabled = true;
        return;
    }
    if (pageMeta) pageMeta.textContent = `Página ${meta.page} de ${Math.max(1, meta.total_pages || 1)} • ${meta.total || 0} resultado(s)`;
    if (prevBtn) prevBtn.disabled = !meta.has_prev;
    if (nextBtn) nextBtn.disabled = !meta.has_next;
}

document.getElementById('btnSalesFilter').addEventListener('click', () => {
    const date = document.getElementById('filterSalesDate').value;
    const client = document.getElementById('filterSalesClient').value.trim();
    const sellerEl = document.getElementById('filterSalesSeller');
    const seller = sellerEl ? sellerEl.value.trim() : '';
    currentSalesFilters = {};
    if (date) currentSalesFilters.date = date;
    if (client) currentSalesFilters.client = client;
    if (seller) currentSalesFilters.seller = seller;
    currentSalesPage = 1;
    loadSales(currentSalesFilters, currentSalesPage);
});

document.getElementById('btnSalesClear').addEventListener('click', () => {
    document.getElementById('filterSalesDate').value = '';
    document.getElementById('filterSalesClient').value = '';
    const sellerEl = document.getElementById('filterSalesSeller');
    if(sellerEl) sellerEl.value = '';
    currentSalesFilters = {};
    currentSalesPage = 1;
    loadSales({}, currentSalesPage);
});

document.getElementById('salesPrev').addEventListener('click', () => {
    if (lastSalesMeta && lastSalesMeta.has_prev) {
        currentSalesPage = Math.max(1, (lastSalesMeta.page || 1) - 1);
        loadSales(currentSalesFilters, currentSalesPage);
    }
});

document.getElementById('salesNext').addEventListener('click', () => {
    if (lastSalesMeta && lastSalesMeta.has_next) {
        currentSalesPage = (lastSalesMeta.page || 1) + 1;
        loadSales(currentSalesFilters, currentSalesPage);
    }
});

document.getElementById('salesPerPage').addEventListener('change', (e) => {
    const val = parseInt(e.target.value, 10) || 20;
    currentSalesPerPage = val;
    currentSalesPage = 1;
    loadSales(currentSalesFilters, currentSalesPage);
});

loadSales();

</script>
</body>
</html>