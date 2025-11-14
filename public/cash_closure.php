<?php
// public/cash_closure.php - Interfaz de cierre de caja
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_admin();
$config = require __DIR__ . '/../config.php';
$csrf = csrf_token();
$currSym = currency_symbol();
$currPos = currency_position();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Cierre de Caja</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title"><i class="bi bi-cash-stack"></i> Cierre de Caja</h2>
        <div>
          <a class="btn" href="reports.php">Reportes</a>
          <a class="btn" href="index.php">Panel</a>
        </div>
      </div>

      <div class="content-wrapper">
        <!-- Nuevo Cierre de Caja -->
        <div class="card" style="margin-bottom:1.5rem">
          <h4 style="margin-bottom:1rem"><i class="bi bi-calculator"></i> Realizar Cierre de Caja</h4>
          
          <div style="display:flex;gap:1rem;margin-bottom:1rem;align-items:center;flex-wrap:wrap">
            <div>
              <label for="closureDate" style="display:block;margin-bottom:4px;font-weight:500">Fecha:</label>
              <input type="date" id="closureDate" class="form-input" style="padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <button id="btnLoadSummary" class="btn" style="align-self:flex-end">Cargar Resumen del Día</button>
          </div>

          <div id="summarySection" style="display:none">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1.5rem">
              <div style="padding:1rem;background:#e7f3ff;border-radius:8px;border-left:4px solid #0d6efd">
                <div style="font-size:0.85rem;color:#666;margin-bottom:4px">Total Ventas</div>
                <div id="summaryTotalSales" style="font-size:1.5rem;font-weight:700;color:#0d6efd">$0.00</div>
                <div id="summarySalesCount" style="font-size:0.8rem;color:#666;margin-top:4px">0 ventas</div>
              </div>

              <div style="padding:1rem;background:#d4edda;border-radius:8px;border-left:4px solid #28a745">
                <div style="font-size:0.85rem;color:#666;margin-bottom:4px">Ventas en Efectivo</div>
                <div id="summaryCashSales" style="font-size:1.5rem;font-weight:700;color:#28a745">$0.00</div>
                <div style="font-size:0.8rem;color:#666;margin-top:4px">Esperado en caja</div>
              </div>

              <div style="padding:1rem;background:#fff3cd;border-radius:8px;border-left:4px solid #ffc107">
                <div style="font-size:0.85rem;color:#666;margin-bottom:4px">Tarjeta</div>
                <div id="summaryCardSales" style="font-size:1.5rem;font-weight:700;color:#e68a00">$0.00</div>
              </div>

              <div style="padding:1rem;background:#f8d7da;border-radius:8px;border-left:4px solid #dc3545">
                <div style="font-size:0.85rem;color:#666;margin-bottom:4px">Total Egresos</div>
                <div id="summaryExpenses" style="font-size:1.5rem;font-weight:700;color:#dc3545">$0.00</div>
              </div>
            </div>

            <div style="padding:1.5rem;background:#f8f9fa;border-radius:8px;margin-bottom:1.5rem">
              <h5 style="margin-bottom:1rem;color:#495057">Ingrese el Monto Real en Caja</h5>
              <div style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap">
                <div style="flex:1;min-width:200px">
                  <label for="actualCash" style="display:block;margin-bottom:4px;font-weight:500">Efectivo Contado (<?php echo htmlspecialchars($currSym); ?>):</label>
                  <input type="number" id="actualCash" step="0.01" min="0" class="form-input" 
                         style="padding:10px;border:2px solid #28a745;border-radius:6px;font-size:1.1rem;width:100%"
                         placeholder="0.00">
                </div>
                <div style="flex:2;min-width:300px">
                  <label for="closureNotes" style="display:block;margin-bottom:4px;font-weight:500">Notas/Observaciones:</label>
                  <input type="text" id="closureNotes" class="form-input" 
                         style="padding:10px;border:1px solid #ddd;border-radius:6px;width:100%"
                         placeholder="Ej: Faltante por cambio entregado incorrectamente">
                </div>
              </div>

              <div id="differenceDisplay" style="display:none;margin-top:1rem;padding:1rem;border-radius:8px;font-size:1.1rem;font-weight:600">
                <span id="differenceLabel"></span>: <span id="differenceAmount"></span>
              </div>
            </div>

            <div style="display:flex;gap:1rem;justify-content:flex-end">
              <button id="btnCancelClosure" class="btn btn-secondary">Cancelar</button>
              <button id="btnSaveClosure" class="btn" style="background:#28a745;padding:12px 24px;font-size:1rem">
                <i class="bi bi-save"></i> Guardar Cierre de Caja
              </button>
            </div>
          </div>
        </div>

        <!-- Historial de Cierres -->
        <div class="card">
          <h4 style="margin-bottom:1rem"><i class="bi bi-clock-history"></i> Historial de Cierres de Caja</h4>
          <div id="historyWrap">Cargando historial...</div>
          <div id="historyPagination" style="margin-top:1rem;display:flex;gap:8px;align-items:center;justify-content:flex-end;flex-wrap:wrap">
            <div style="margin-right:auto;display:flex;align-items:center;gap:6px">
              <label for="historyPerPage" class="muted">Resultados por página:</label>
              <select id="historyPerPage" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd">
                <option value="10">10</option>
                <option value="20" selected>20</option>
                <option value="50">50</option>
              </select>
            </div>
            <button id="historyPrev" class="btn btn-secondary btn-sm">Anterior</button>
            <span id="historyPageMeta" class="muted"></span>
            <button id="historyNext" class="btn btn-secondary btn-sm">Siguiente</button>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
const apiClosure = 'api/cash_closure.php';
const CURRENCY = { symbol: <?php echo json_encode($currSym, JSON_UNESCAPED_UNICODE); ?>, position: <?php echo json_encode($currPos, JSON_UNESCAPED_UNICODE); ?> };
const CSRF_TOKEN = <?php echo json_encode($csrf, JSON_UNESCAPED_UNICODE); ?>;

function fmtCurrency(n){ 
  const num = Number(n)||0; 
  const v = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); 
  return (CURRENCY.position==='right') ? (v + ' ' + CURRENCY.symbol) : (CURRENCY.symbol + v); 
}

async function fetchJson(url, options = {}){
  try{
    const r = await fetch(url, options);
    const text = await r.text();
    try { return JSON.parse(text); }
    catch(e){ 
      console.error('❌ Respuesta no JSON de', url); 
      console.error('📄 Contenido:', text.substring(0,500)); 
      return {success:false, message:'Respuesta no válida del servidor'}; 
    }
  } catch(err){ 
    console.error('❌ Error de red', url, err); 
    return {success:false, message:'Error de red'}; 
  }
}

let currentSummary = null;

// Cargar resumen del día
document.getElementById('btnLoadSummary').addEventListener('click', async ()=>{
  const date = document.getElementById('closureDate').value;
  if(!date){
    alert('Por favor seleccione una fecha');
    return;
  }

  const res = await fetchJson(`${apiClosure}?action=summary&date=${date}`);
  if(!res.success){
    alert('Error al cargar resumen: ' + (res.message || 'Error desconocido'));
    return;
  }

  const data = res.data;
  currentSummary = data;

  if(data.has_closure){
    alert('Ya existe un cierre de caja para esta fecha (ID: ' + data.closure_id + ')');
    return;
  }

  document.getElementById('summaryTotalSales').textContent = fmtCurrency(data.total_sales);
  document.getElementById('summarySalesCount').textContent = `${data.sales_count} venta${data.sales_count !== 1 ? 's' : ''}`;
  document.getElementById('summaryCashSales').textContent = fmtCurrency(data.cash_sales);
  document.getElementById('summaryCardSales').textContent = fmtCurrency(data.card_sales + data.transfer_sales);
  document.getElementById('summaryExpenses').textContent = fmtCurrency(data.total_expenses);

  document.getElementById('summarySection').style.display = 'block';
  document.getElementById('actualCash').value = '';
  document.getElementById('closureNotes').value = '';
  document.getElementById('differenceDisplay').style.display = 'none';
});

// Calcular diferencia en tiempo real
document.getElementById('actualCash').addEventListener('input', ()=>{
  if(!currentSummary) return;
  
  const actual = parseFloat(document.getElementById('actualCash').value) || 0;
  const expected = currentSummary.expected_cash;
  const diff = actual - expected;

  const diffDisplay = document.getElementById('differenceDisplay');
  const diffLabel = document.getElementById('differenceLabel');
  const diffAmount = document.getElementById('differenceAmount');

  if(diff === 0){
    diffDisplay.style.display = 'none';
  } else {
    diffDisplay.style.display = 'block';
    diffDisplay.style.background = diff > 0 ? '#d4edda' : '#f8d7da';
    diffDisplay.style.color = diff > 0 ? '#155724' : '#721c24';
    diffLabel.textContent = diff > 0 ? 'SOBRANTE' : 'FALTANTE';
    diffAmount.textContent = fmtCurrency(Math.abs(diff));
  }
});

// Cancelar cierre
document.getElementById('btnCancelClosure').addEventListener('click', ()=>{
  document.getElementById('summarySection').style.display = 'none';
  currentSummary = null;
});

// Guardar cierre
document.getElementById('btnSaveClosure').addEventListener('click', async ()=>{
  if(!currentSummary){
    alert('Primero debe cargar el resumen del día');
    return;
  }

  const actualCash = parseFloat(document.getElementById('actualCash').value);
  if(isNaN(actualCash) || actualCash < 0){
    alert('Por favor ingrese un monto válido en efectivo');
    return;
  }

  const notes = document.getElementById('closureNotes').value.trim();
  const date = document.getElementById('closureDate').value;

  if(!confirm('¿Confirma que desea guardar este cierre de caja?\n\nEsperado: ' + fmtCurrency(currentSummary.expected_cash) + '\nReal: ' + fmtCurrency(actualCash))){
    return;
  }

  const formData = new URLSearchParams();
  formData.append('csrf_token', CSRF_TOKEN);
  formData.append('date', date);
  formData.append('actual_cash', actualCash);
  formData.append('notes', notes);

  const res = await fetchJson(apiClosure, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: formData.toString()
  });

  if(res.success){
    alert('✅ Cierre de caja guardado exitosamente\n\n' + 
          'Esperado: ' + fmtCurrency(res.data.expected_cash) + '\n' +
          'Real: ' + fmtCurrency(res.data.actual_cash) + '\n' +
          'Diferencia: ' + fmtCurrency(res.data.difference));
    document.getElementById('summarySection').style.display = 'none';
    currentSummary = null;
    loadHistory();
  } else {
    alert('❌ Error: ' + (res.message || 'Error desconocido'));
  }
});

// Historial
let currentPage = 1;
let currentPerPage = 20;
let lastMeta = null;

async function loadHistory(page = 1){
  const res = await fetchJson(`${apiClosure}?action=history&page=${page}&per_page=${currentPerPage}`);
  if(!res.success){
    document.getElementById('historyWrap').innerHTML = '<div style="color:red">Error al cargar historial</div>';
    return;
  }

  lastMeta = res.meta;
  renderHistory(res.data);
  updatePagination(res.meta);
}

function renderHistory(closures){
  if(!closures.length){
    document.getElementById('historyWrap').innerHTML = '<div class="muted">No hay cierres registrados</div>';
    return;
  }

  let html = `<div style="overflow-x:auto"><table class="table">
    <thead>
      <tr>
        <th>#</th>
        <th>Fecha</th>
        <th>Usuario</th>
        <th>Ventas</th>
        <th>Esperado</th>
        <th>Real</th>
        <th>Diferencia</th>
        <th>Egresos</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>`;

  closures.forEach(c => {
    const diff = parseFloat(c.difference);
    const diffColor = diff === 0 ? '#6c757d' : (diff > 0 ? '#28a745' : '#dc3545');
    const diffIcon = diff === 0 ? 'check-circle' : (diff > 0 ? 'arrow-up-circle' : 'arrow-down-circle');
    
    html += `<tr>
      <td>${c.id}</td>
      <td>${new Date(c.closure_date).toLocaleDateString('es')}</td>
      <td>${c.full_name || c.username}</td>
      <td>${c.sales_count}</td>
      <td>${fmtCurrency(c.expected_cash)}</td>
      <td>${fmtCurrency(c.actual_cash)}</td>
      <td style="color:${diffColor};font-weight:600">
        <i class="bi bi-${diffIcon}"></i> ${fmtCurrency(Math.abs(diff))}
      </td>
      <td>${fmtCurrency(c.total_expenses)}</td>
      <td>
        <a href="cash_closure_print.php?id=${c.id}" target="_blank" title="Imprimir reporte" class="btn btn-sm">
          <i class="bi bi-printer"></i>
        </a>
        <button onclick="deleteClosure(${c.id}, '${c.closure_date}')" title="Eliminar" class="btn btn-sm" style="background:#dc3545;color:white;margin-left:4px">
          <i class="bi bi-trash"></i>
        </button>
      </td>
    </tr>`;
  });

  html += '</tbody></table></div>';
  document.getElementById('historyWrap').innerHTML = html;
}

function updatePagination(meta){
  const prevBtn = document.getElementById('historyPrev');
  const nextBtn = document.getElementById('historyNext');
  const pageMeta = document.getElementById('historyPageMeta');
  
  if(!meta){
    if(pageMeta) pageMeta.textContent = '';
    if(prevBtn) prevBtn.disabled = true;
    if(nextBtn) nextBtn.disabled = true;
    return;
  }
  
  if(pageMeta) pageMeta.textContent = `Página ${meta.page} de ${Math.max(1, meta.total_pages || 1)} • ${meta.total || 0} cierre(s)`;
  if(prevBtn) prevBtn.disabled = !meta.has_prev;
  if(nextBtn) nextBtn.disabled = !meta.has_next;
}

document.getElementById('historyPrev').addEventListener('click', ()=>{
  if(lastMeta && lastMeta.has_prev){
    currentPage = Math.max(1, (lastMeta.page || 1) - 1);
    loadHistory(currentPage);
  }
});

document.getElementById('historyNext').addEventListener('click', ()=>{
  if(lastMeta && lastMeta.has_next){
    currentPage = (lastMeta.page || 1) + 1;
    loadHistory(currentPage);
  }
});

document.getElementById('historyPerPage').addEventListener('change', (e)=>{
  currentPerPage = parseInt(e.target.value, 10) || 20;
  currentPage = 1;
  loadHistory(currentPage);
});

async function deleteClosure(id, date){
  if(!confirm(`¿Está seguro de eliminar el cierre de caja del ${new Date(date).toLocaleDateString('es')}?`)){
    return;
  }

  const res = await fetchJson(apiClosure, {
    method: 'DELETE',
    headers: { 
      'Content-Type': 'application/x-www-form-urlencoded',
      'X-CSRF-Token': CSRF_TOKEN
    },
    body: `id=${id}`
  });

  if(res.success){
    alert('✅ Cierre eliminado');
    loadHistory(currentPage);
  } else {
    alert('❌ Error: ' + (res.message || 'Error desconocido'));
  }
}

// Inicializar
document.getElementById('closureDate').value = new Date().toISOString().split('T')[0];
loadHistory();
</script>
</body>
</html>
