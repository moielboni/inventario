<?php
// public/reports.php - dashboard y reportes
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_permission('reports');
$config = require __DIR__ . '/../config.php';
$csrf = csrf_token();
$currSym = currency_symbol();
$currPos = currency_position();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reportes y Dashboard</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title">Reportes</h2>
        <div>
          <a class="btn" href="index.php">Panel</a>
          <a class="btn" href="sales_pos.php">POS</a>
        </div>
      </div>

      <div class="content-wrapper">
        <?php if(is_admin()): ?>
        <!-- Ganancias, Ventas y Utilidad Neta en grid -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(350px,1fr));gap:1rem;margin-bottom:1rem">
          <!-- Ganancias card -->
          <div class="card">
            <h4>Ganancias</h4>
            <div style="display:flex;gap:8px;margin-bottom:1rem;flex-wrap:wrap;align-items:center">
              <label for="profitFilter" style="font-weight:500;font-size:0.9rem">Filtrar por:</label>
              <select id="profitFilter" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;font-size:0.9rem">
                <option value="day" selected>Día específico</option>
                <option value="current">Mes actual</option>
                <option value="month">Mes específico</option>
                <option value="year">Todo un año</option>
              </select>
              <input type="date" id="profitDate" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;display:inline-block;font-size:0.9rem">
              <select id="profitYear" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;display:none;font-size:0.9rem">
                <?php 
                $currentYear = date('Y');
                for($y = $currentYear; $y >= $currentYear - 5; $y--): ?>
                  <option value="<?php echo $y ?>"><?php echo $y ?></option>
                <?php endfor; ?>
              </select>
              <select id="profitMonth" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;display:none;font-size:0.9rem">
                <option value="1">Enero</option>
                <option value="2">Febrero</option>
                <option value="3">Marzo</option>
                <option value="4">Abril</option>
                <option value="5">Mayo</option>
                <option value="6">Junio</option>
                <option value="7">Julio</option>
                <option value="8">Agosto</option>
                <option value="9">Septiembre</option>
                <option value="10">Octubre</option>
                <option value="11">Noviembre</option>
                <option value="12">Diciembre</option>
              </select>
            </div>
            <div class="stat">
              <p class="amount" id="profitAmount" style="font-size:1.8rem;color:#198754;font-weight:700">Cargando...</p>
              <p class="label" id="profitBreakdown" style="margin-top:4px;color:#6c757d;font-size:0.85rem"></p>
              <p class="label" id="profitLabel" style="margin-top:8px;color:#6c757d;font-size:0.9rem"></p>
            </div>
          </div>

          <!-- Total de Ventas card -->
          <div class="card">
            <h4>Total de Ventas</h4>
            <div style="display:flex;gap:8px;margin-bottom:1rem;flex-wrap:wrap;align-items:center">
              <label for="monthSalesFilter" style="font-weight:500;font-size:0.9rem">Filtrar por:</label>
              <select id="monthSalesFilter" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;font-size:0.9rem">
                <option value="day" selected>Día específico</option>
                <option value="current">Mes actual</option>
                <option value="year">Todo un año</option>
                <option value="month">Mes específico</option>
              </select>
              <input type="date" id="monthSalesDate" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;display:none;font-size:0.9rem">
              <select id="monthSalesYear" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;display:none;font-size:0.9rem">
                <?php 
                $currentYear = date('Y');
                for($y = $currentYear; $y >= $currentYear - 5; $y--): ?>
                  <option value="<?php echo $y ?>"><?php echo $y ?></option>
                <?php endfor; ?>
              </select>
              <select id="monthSalesMonth" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;display:none;font-size:0.9rem">
                <option value="1">Enero</option>
                <option value="2">Febrero</option>
                <option value="3">Marzo</option>
                <option value="4">Abril</option>
                <option value="5">Mayo</option>
                <option value="6">Junio</option>
                <option value="7">Julio</option>
                <option value="8">Agosto</option>
                <option value="9">Septiembre</option>
                <option value="10">Octubre</option>
                <option value="11">Noviembre</option>
                <option value="12">Diciembre</option>
              </select>
            </div>
            <div class="stat">
              <p class="amount" id="monthSalesAmount" style="font-size:1.8rem;color:#0d6efd;font-weight:700">Cargando...</p>
              <p class="label" id="monthSalesLabel" style="margin-top:8px;color:#6c757d;font-size:0.9rem"></p>
            </div>
          </div>

          <!-- Utilidad Neta card (Ganancias - Egresos) -->
          <div class="card">
            <h4>Utilidad Neta</h4>
            <div style="display:flex;gap:8px;margin-bottom:1rem;flex-wrap:wrap;align-items:center">
              <label for="netProfitFilter" style="font-weight:500;font-size:0.9rem">Filtrar por:</label>
              <select id="netProfitFilter" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;font-size:0.9rem">
                <option value="day" selected>Día específico</option>
                <option value="current">Mes actual</option>
                <option value="month">Mes específico</option>
                <option value="year">Todo un año</option>
              </select>
              <input type="date" id="netProfitDate" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;display:inline-block;font-size:0.9rem">
              <select id="netProfitYear" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;display:none;font-size:0.9rem">
                <?php 
                $currentYear = date('Y');
                for($y = $currentYear; $y >= $currentYear - 5; $y--): ?>
                  <option value="<?php echo $y ?>"><?php echo $y ?></option>
                <?php endfor; ?>
              </select>
              <select id="netProfitMonth" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd;display:none;font-size:0.9rem">
                <option value="1">Enero</option>
                <option value="2">Febrero</option>
                <option value="3">Marzo</option>
                <option value="4">Abril</option>
                <option value="5">Mayo</option>
                <option value="6">Junio</option>
                <option value="7">Julio</option>
                <option value="8">Agosto</option>
                <option value="9">Septiembre</option>
                <option value="10">Octubre</option>
                <option value="11">Noviembre</option>
                <option value="12">Diciembre</option>
              </select>
            </div>
            <div class="stat">
              <p class="amount" id="netProfitAmount" style="font-size:1.8rem;color:#198754;font-weight:700">Cargando...</p>
              <p class="label" id="netProfitBreakdown" style="margin-top:4px;color:#6c757d;font-size:0.85rem"></p>
              <p class="label" id="netProfitLabel" style="margin-top:8px;color:#6c757d;font-size:0.9rem"></p>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <div class="grid">
        <div class="card">
          <h4>Ventas últimos 30 días</h4>
          <canvas id="salesChart" height="120"></canvas>
          <div style="margin-top:8px"><button id="exportSalesCsv" class="btn">Exportar CSV</button></div>
        </div>

        <div class="card">
          <h4>Productos más vendidos</h4>
          <canvas id="topChart" height="120"></canvas>
          <div style="margin-top:8px"><button id="exportTopCsv" class="btn">Exportar CSV</button></div>
        </div>

        <div class="card">
          <h4>Inventario bajo</h4>
          <div id="lowWrap"></div>
          <div style="margin-top:8px"><button id="exportLowCsv" class="btn">Exportar CSV</button></div>
        </div>
      </div>

      <?php if(is_admin()): ?>
      <div class="card" style="margin-top:1rem">
        <h4>Historial de Ventas</h4>
        <div style="display:flex;gap:8px;margin-bottom:1rem;flex-wrap:wrap">
          <input type="date" id="filterDate" placeholder="Fecha" style="padding:8px;border:1px solid #ddd;border-radius:6px">
          <input type="text" id="filterClient" placeholder="Cliente" style="padding:8px;border:1px solid #ddd;border-radius:6px;flex:1;min-width:200px">
          <input type="text" id="filterSeller" placeholder="Vendedor" style="padding:8px;border:1px solid #ddd;border-radius:6px;flex:1;min-width:200px">
          <button id="btnFilter" class="btn">Filtrar</button>
          <button id="btnClear" class="btn btn-secondary">Limpiar</button>
        </div>
        <div id="salesWrap">Cargando ventas...</div>
        <div id="salesTotal" style="margin-top:1rem;padding:1rem;background:#f8f9fa;border-radius:6px;font-weight:bold;font-size:1.1rem;text-align:right"></div>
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
      <?php endif; ?>
    </div>
  </div>

<script>
const apiReports = 'api/reports.php';
const apiExport = 'api/export.php';
const CURRENCY = { symbol: <?php echo json_encode($currSym, JSON_UNESCAPED_UNICODE); ?>, position: <?php echo json_encode($currPos, JSON_UNESCAPED_UNICODE); ?> };
function fmtCurrency(n){ const num = Number(n)||0; const v = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); return (CURRENCY.position==='right') ? (v + ' ' + CURRENCY.symbol) : (CURRENCY.symbol + v); }
// Profit card logic
async function loadProfit(){
  const filter = document.getElementById('profitFilter').value;
  const year = document.getElementById('profitYear').value;
  const month = document.getElementById('profitMonth').value;
  const date = document.getElementById('profitDate').value;

  let url = apiReports + '?type=profit_summary&filter=' + filter;
  if(filter === 'year') url += '&year=' + year;
  if(filter === 'month') url += '&year=' + year + '&month=' + month;
  if(filter === 'day') url += '&date=' + date;

  const res = await fetchJson(url);
  if(!res.success){
    document.getElementById('profitAmount').textContent = 'Error';
    document.getElementById('profitLabel').textContent = '';
    document.getElementById('profitBreakdown').textContent = '';
    return;
  }
  const d = res.data;
  const profitEl = document.getElementById('profitAmount');
  profitEl.textContent = fmtCurrency(d.profit);
  // Color: rojo si es negativo, verde si es cero o positivo
  const profitVal = Number(d.profit) || 0;
  profitEl.style.color = (profitVal < 0) ? '#dc3545' : '#198754';
  const basisLabel = (d.basis === 'net') ? 'Ingresos (neto)' : 'Ingresos (bruto)';
  document.getElementById('profitBreakdown').textContent = `${basisLabel}: ${fmtCurrency(d.revenue_net)} • Costos: ${fmtCurrency(d.cost)}`;

  let label = '';
  if(filter === 'current'){
    const now = new Date();
    const monthName = now.toLocaleString('es', {month:'long'});
    label = `Mes actual: ${monthName.charAt(0).toUpperCase() + monthName.slice(1)} ${now.getFullYear()}`;
  } else if(filter === 'year'){
    label = `Año ${d.year}`;
  } else if(filter === 'month'){
    const monthNames = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    label = `${monthNames[d.month - 1]} ${d.year}`;
  } else if(filter === 'day'){
    const dd = new Date(d.date + 'T00:00:00');
    label = dd.toLocaleDateString('es', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
  }
  document.getElementById('profitLabel').textContent = label;
}

// Wire up Profit card only if present (admin view)
(function(){
  const filterEl = document.getElementById('profitFilter');
  const yearSel = document.getElementById('profitYear');
  const monthSel = document.getElementById('profitMonth');
  const dateSel = document.getElementById('profitDate');
  if(!filterEl) return;

  filterEl.addEventListener('change', (e)=>{
    const val = e.target.value;
    if(val === 'current'){
      yearSel.style.display = 'none';
      monthSel.style.display = 'none';
      dateSel.style.display = 'none';
    } else if(val === 'day'){
      yearSel.style.display = 'none';
      monthSel.style.display = 'none';
      dateSel.style.display = 'inline-block';
      const now = new Date();
      dateSel.value = now.toISOString().split('T')[0];
    } else if(val === 'year'){
      yearSel.style.display = 'inline-block';
      monthSel.style.display = 'none';
      dateSel.style.display = 'none';
    } else if(val === 'month'){
      yearSel.style.display = 'inline-block';
      monthSel.style.display = 'inline-block';
      dateSel.style.display = 'none';
      const now = new Date();
      monthSel.value = now.getMonth() + 1;
    }
    loadProfit();
  });
  if(yearSel) yearSel.addEventListener('change', loadProfit);
  if(monthSel) monthSel.addEventListener('change', loadProfit);
  if(dateSel) dateSel.addEventListener('change', loadProfit);

  // Initialize defaults: Day with today
  filterEl.value = 'day';
  yearSel.style.display = 'none';
  monthSel.style.display = 'none';
  dateSel.style.display = 'inline-block';
  const now = new Date();
  dateSel.value = now.toISOString().split('T')[0];

  loadProfit();
})();


async function fetchJson(url){
  try{
    const r = await fetch(url);
    const text = await r.text();
    try { return JSON.parse(text); }
    catch(e){ console.error('❌ Respuesta no JSON de', url); console.error('📄 Contenido:', text.substring(0,500)); return {success:false, message:'Respuesta no válida del servidor'}; }
  } catch(err){ console.error('❌ Error de red', url, err); return {success:false, message:'Error de red'}; }
}

async function loadSales(){
  const res = await fetchJson(apiReports + '?type=daily');
  if(!res.success) return;
  const labels = res.data.map(r=>r.label);
  const values = res.data.map(r=>parseFloat(r.total));
  const ctx = document.getElementById('salesChart').getContext('2d');
  new Chart(ctx, {type:'line', data:{labels, datasets:[{label:'Ventas',data:values, borderColor:'#0d6efd', backgroundColor:'rgba(13,110,253,0.1)'}]}, options:{ scales:{ y:{ ticks:{ callback:(val)=> Number(val).toLocaleString('en-US') } } } }});
}

async function loadTop(){
  const res = await fetchJson(apiReports + '?type=top_products&limit=10');
  if(!res.success) return;
  const labels = res.data.map(r=>r.name);
  const values = res.data.map(r=>parseInt(r.total_sold));
  const ctx = document.getElementById('topChart').getContext('2d');
  new Chart(ctx, {type:'bar', data:{labels, datasets:[{label:'Unidades vendidas',data:values, backgroundColor:'#28a745'}]}, options:{ scales:{ y:{ ticks:{ callback:(val)=> Number(val).toLocaleString('en-US') } } } }});
}

async function loadLow(){
  const res = await fetchJson(apiReports + '?type=low_stock');
  if(!res.success) return;
  const rows = res.data;
  if(!rows.length){ document.getElementById('lowWrap').innerHTML = '<div class="muted">No hay productos con stock bajo</div>'; return; }
  let html = '<table class="table"><thead><tr><th>Cod</th><th>Nombre</th><th>Stock</th><th>Min</th></tr></thead><tbody>';
  rows.forEach(r=> html += `<tr><td>${r.code}</td><td>${r.name}</td><td>${r.stock}</td><td>${r.stock_min}</td></tr>`);
  html += '</tbody></table>';
  document.getElementById('lowWrap').innerHTML = html;
}

// exports
document.getElementById('exportSalesCsv').addEventListener('click', ()=>{ window.location.href = apiExport + '?type=daily'; });
document.getElementById('exportTopCsv').addEventListener('click', ()=>{ window.location.href = apiExport + '?type=top_products&limit=100'; });
document.getElementById('exportLowCsv').addEventListener('click', ()=>{ window.location.href = apiExport + '?type=low_stock'; });

<?php if(is_admin()): ?>
// Ventas admin
const apiSales = 'api/sales_list.php';
let currentFilters = {};
let currentPage = 1;
let lastMeta = null;
let currentPerPage = 20;

async function loadSalesList(filters = {}, page = 1){
  const params = new URLSearchParams({...filters, page, per_page: currentPerPage});
  const res = await fetchJson(apiSales + '?' + params.toString());
  if(!res.success) {
    document.getElementById('salesWrap').innerHTML = '<div style="color:red">Error al cargar ventas</div>';
    return;
  }
  lastMeta = res.meta || null;
  renderSales(res.data, lastMeta);
  updatePagination(lastMeta);
}

function renderSales(sales, meta){
  if(!sales.length){
    document.getElementById('salesWrap').innerHTML = '<div class="muted">No hay ventas registradas</div>';
    const totalEl = document.getElementById('salesTotal');
    if(totalEl) totalEl.innerHTML = '';
    return;
  }

  let html = `<table class="table">
    <thead>
      <tr>
        <th>#</th>
        <th>Fecha</th>
        <th>Cliente</th>
        <th>Total</th>
        <th>Método</th>
        <th>Usuario</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>`;

  let totalSum = 0;
  sales.forEach(sale => {
    totalSum += parseFloat(sale.total);
    const hasInvoice = sale.invoice_id ? true : false;
    html += `<tr>
      <td>${sale.id}</td>
      <td>${new Date(sale.created_at).toLocaleString()}</td>
      <td>${sale.customer_name}</td>
      <td>${fmtCurrency(sale.total)}</td>
      <td>${sale.payment_method}</td>
      <td>${sale.user_name}</td>
      <td>
        <a href="receipt.php?id=${sale.id}" target="_blank" title="Ver ticket">
          <i class="bi bi-receipt"></i>
        </a>
        ${hasInvoice ? `<a href="invoice_print.php?id=${sale.invoice_id}" target="_blank" title="Ver factura" style="margin-left:8px">
          <i class="bi bi-file-text"></i>
        </a>` : ''}
      </td>
    </tr>`;
  });

  html += '</tbody></table>';
  document.getElementById('salesWrap').innerHTML = html;
  const totalEl = document.getElementById('salesTotal');
  if(meta && meta.filters_applied){
    const count = meta.total ?? sales.length;
    const sum = (meta.sum_total ?? totalSum);
    totalEl.innerHTML = `Total filtrado: ${fmtCurrency(sum)} (${count} venta${count !== 1 ? 's' : ''})`;
  } else {
    totalEl.innerHTML = '';
  }
}

document.getElementById('btnFilter').addEventListener('click', ()=>{
  const date = document.getElementById('filterDate').value;
  const client = document.getElementById('filterClient').value.trim();
  const seller = document.getElementById('filterSeller').value.trim();
  currentFilters = {};
  if(date) currentFilters.date = date;
  if(client) currentFilters.client = client;
  if(seller) currentFilters.seller = seller;
  currentPage = 1;
  loadSalesList(currentFilters, currentPage);
});

document.getElementById('btnClear').addEventListener('click', ()=>{
  document.getElementById('filterDate').value = '';
  document.getElementById('filterClient').value = '';
  document.getElementById('filterSeller').value = '';
  currentFilters = {};
  currentPage = 1;
  loadSalesList({}, currentPage);
});

function updatePagination(meta){
  const prevBtn = document.getElementById('salesPrev');
  const nextBtn = document.getElementById('salesNext');
  const pageMeta = document.getElementById('salesPageMeta');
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

document.getElementById('salesPrev').addEventListener('click', ()=>{
  if(lastMeta && lastMeta.has_prev){
    currentPage = Math.max(1, (lastMeta.page || 1) - 1);
    loadSalesList(currentFilters, currentPage);
  }
});

document.getElementById('salesNext').addEventListener('click', ()=>{
  if(lastMeta && lastMeta.has_next){
    currentPage = (lastMeta.page || 1) + 1;
    loadSalesList(currentFilters, currentPage);
  }
});

document.getElementById('salesPerPage').addEventListener('change', (e)=>{
  const val = parseInt(e.target.value, 10) || 20;
  currentPerPage = val;
  currentPage = 1;
  loadSalesList(currentFilters, currentPage);
});

loadSalesList({}, currentPage);

// Month sales card
async function loadMonthSales(){
  const filter = document.getElementById('monthSalesFilter').value;
  const year = document.getElementById('monthSalesYear').value;
  const month = document.getElementById('monthSalesMonth').value;
  const date = document.getElementById('monthSalesDate').value;
  
  let url = apiReports + '?type=month_sales&filter=' + filter;
  if(filter === 'year') url += '&year=' + year;
  if(filter === 'month') url += '&year=' + year + '&month=' + month;
  if(filter === 'day') url += '&date=' + date;
  
  const res = await fetchJson(url);
  if(!res.success){
    document.getElementById('monthSalesAmount').textContent = 'Error';
    document.getElementById('monthSalesLabel').textContent = '';
    return;
  }
  
  const data = res.data;
  document.getElementById('monthSalesAmount').textContent = fmtCurrency(data.sum);
  
  let label = '';
  if(filter === 'current'){
    const now = new Date();
    const monthName = now.toLocaleString('es', {month:'long'});
    label = `${monthName.charAt(0).toUpperCase() + monthName.slice(1)} ${now.getFullYear()}`;
  } else if(filter === 'year'){
    label = `Año ${data.year}`;
  } else if(filter === 'month'){
    const monthNames = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    label = `${monthNames[data.month - 1]} ${data.year}`;
  } else if(filter === 'day'){
    const d = new Date(data.date + 'T00:00:00');
    label = d.toLocaleDateString('es', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
  }
  document.getElementById('monthSalesLabel').textContent = label;
}

// Wire up Month Sales card only if present (admin view)
(() => {
  const filterEl = document.getElementById('monthSalesFilter');
  const yearSel = document.getElementById('monthSalesYear');
  const monthSel = document.getElementById('monthSalesMonth');
  const dateSel = document.getElementById('monthSalesDate');
  if(!filterEl) return;

  filterEl.addEventListener('change', (e)=>{
    const val = e.target.value;
    if(val === 'current'){
      yearSel.style.display = 'none';
      monthSel.style.display = 'none';
      dateSel.style.display = 'none';
    } else if(val === 'day'){
      yearSel.style.display = 'none';
      monthSel.style.display = 'none';
      dateSel.style.display = 'inline-block';
      const now = new Date();
      dateSel.value = now.toISOString().split('T')[0];
    } else if(val === 'year'){
      yearSel.style.display = 'inline-block';
      monthSel.style.display = 'none';
      dateSel.style.display = 'none';
    } else if(val === 'month'){
      yearSel.style.display = 'inline-block';
      monthSel.style.display = 'inline-block';
      dateSel.style.display = 'none';
      const now = new Date();
      monthSel.value = now.getMonth() + 1;
    }
    loadMonthSales();
  });

  if(yearSel) yearSel.addEventListener('change', loadMonthSales);
  if(monthSel) monthSel.addEventListener('change', loadMonthSales);
  if(dateSel) dateSel.addEventListener('change', loadMonthSales);

  // Initialize default: Day with today
  filterEl.value = 'day';
  yearSel.style.display = 'none';
  monthSel.style.display = 'none';
  dateSel.style.display = 'inline-block';
  const now = new Date();
  dateSel.value = now.toISOString().split('T')[0];

  loadMonthSales();
})();

// Net Profit card (Utilidad Neta = Ganancias - Egresos)
async function loadNetProfit(){
  const filter = document.getElementById('netProfitFilter').value;
  const year = document.getElementById('netProfitYear').value;
  const month = document.getElementById('netProfitMonth').value;
  const date = document.getElementById('netProfitDate').value;

  // Cargar ganancias
  let profitUrl = apiReports + '?type=profit_summary&filter=' + filter;
  if(filter === 'year') profitUrl += '&year=' + year;
  if(filter === 'month') profitUrl += '&year=' + year + '&month=' + month;
  if(filter === 'day') profitUrl += '&date=' + date;

  // Cargar egresos
  let expensesUrl = apiReports + '?type=expenses_summary&filter=' + filter;
  if(filter === 'year') expensesUrl += '&year=' + year;
  if(filter === 'month') expensesUrl += '&year=' + year + '&month=' + month;
  if(filter === 'day') expensesUrl += '&date=' + date;

  const [profitRes, expensesRes] = await Promise.all([
    fetchJson(profitUrl),
    fetchJson(expensesUrl)
  ]);

  if(!profitRes.success || !expensesRes.success){
    document.getElementById('netProfitAmount').textContent = 'Error';
    document.getElementById('netProfitLabel').textContent = '';
    document.getElementById('netProfitBreakdown').textContent = '';
    return;
  }

  const profit = Number(profitRes.data.profit) || 0;
  const expenses = Number(expensesRes.data.total_expenses) || 0;
  const netProfit = profit - expenses;

  const netProfitEl = document.getElementById('netProfitAmount');
  netProfitEl.textContent = fmtCurrency(netProfit);
  
  // Color: rojo si es negativo, verde si es cero o positivo
  netProfitEl.style.color = (netProfit < 0) ? '#dc3545' : '#198754';
  
  document.getElementById('netProfitBreakdown').textContent = `Ganancias: ${fmtCurrency(profit)} - Egresos: ${fmtCurrency(expenses)}`;

  let label = '';
  if(filter === 'current'){
    const now = new Date();
    const monthName = now.toLocaleString('es', {month:'long'});
    label = `Mes actual: ${monthName.charAt(0).toUpperCase() + monthName.slice(1)} ${now.getFullYear()}`;
  } else if(filter === 'year'){
    label = `Año ${year}`;
  } else if(filter === 'month'){
    const monthNames = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    label = `${monthNames[month - 1]} ${year}`;
  } else if(filter === 'day'){
    const dd = new Date(date + 'T00:00:00');
    label = dd.toLocaleDateString('es', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
  }
  document.getElementById('netProfitLabel').textContent = label;
}

// Wire up Net Profit card only if present (admin view)
(function(){
  const filterEl = document.getElementById('netProfitFilter');
  const yearSel = document.getElementById('netProfitYear');
  const monthSel = document.getElementById('netProfitMonth');
  const dateSel = document.getElementById('netProfitDate');
  if(!filterEl) return;

  filterEl.addEventListener('change', (e)=>{
    const val = e.target.value;
    if(val === 'current'){
      yearSel.style.display = 'none';
      monthSel.style.display = 'none';
      dateSel.style.display = 'none';
    } else if(val === 'day'){
      yearSel.style.display = 'none';
      monthSel.style.display = 'none';
      dateSel.style.display = 'inline-block';
      const now = new Date();
      dateSel.value = now.toISOString().split('T')[0];
    } else if(val === 'year'){
      yearSel.style.display = 'inline-block';
      monthSel.style.display = 'none';
      dateSel.style.display = 'none';
    } else if(val === 'month'){
      yearSel.style.display = 'inline-block';
      monthSel.style.display = 'inline-block';
      dateSel.style.display = 'none';
      const now = new Date();
      monthSel.value = now.getMonth() + 1;
    }
    loadNetProfit();
  });
  if(yearSel) yearSel.addEventListener('change', loadNetProfit);
  if(monthSel) monthSel.addEventListener('change', loadNetProfit);
  if(dateSel) dateSel.addEventListener('change', loadNetProfit);

  // Initialize defaults: Day with today
  filterEl.value = 'day';
  yearSel.style.display = 'none';
  monthSel.style.display = 'none';
  dateSel.style.display = 'inline-block';
  const now = new Date();
  dateSel.value = now.toISOString().split('T')[0];

  loadNetProfit();
})();
<?php endif; ?>

loadSales(); loadTop(); loadLow();
</script>
</body>
</html>