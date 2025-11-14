<?php
// public/expenses.php - Listado y gestión de egresos
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_permission('expenses', 'view'); // Admin o vendedor con permiso
$config = require __DIR__ . '/../config.php';
$csrf = csrf_token();
$currSym = currency_symbol();
$currPos = currency_position();
$isAdmin = is_admin();
$canCreate = check_permission('expenses','create');
$canEdit = is_admin(); // solo admin puede editar/eliminar
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Egresos</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title">Egresos / Gastos</h2>
        <div>
          <?php if($canCreate): ?>
          <a class="btn" href="expense_form.php">Nuevo Egreso</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="content-wrapper">
        <div class="card">
          <h4>Filtros</h4>
          <div style="display:flex;gap:8px;margin-bottom:1rem;flex-wrap:wrap">
            <input type="date" id="filterDateFrom" placeholder="Fecha desde" style="padding:8px;border:1px solid #ddd;border-radius:6px">
            <input type="date" id="filterDateTo" placeholder="Fecha hasta" style="padding:8px;border:1px solid #ddd;border-radius:6px">
            <input type="text" id="filterDescription" placeholder="Buscar descripción" style="padding:8px;border:1px solid #ddd;border-radius:6px;flex:1;min-width:200px">
            <select id="filterPaymentMethod" style="padding:8px;border:1px solid #ddd;border-radius:6px">
              <option value="">Todos los métodos</option>
              <option value="Efectivo">Efectivo</option>
              <option value="Tarjeta">Tarjeta</option>
              <option value="Transferencia">Transferencia</option>
              <option value="Cheque">Cheque</option>
            </select>
            <button id="btnFilter" class="btn">Filtrar</button>
            <button id="btnClear" class="btn btn-secondary">Limpiar</button>
          </div>
          
          <div id="expensesWrap">Cargando egresos...</div>
          
          <div id="expensesTotal" style="margin-top:1rem;padding:1rem;background:#f8f9fa;border-radius:6px;font-weight:bold;font-size:1.1rem;text-align:right"></div>
          
          <div id="expensesPagination" style="margin-top:0.5rem;display:flex;gap:8px;align-items:center;justify-content:flex-end;flex-wrap:wrap">
            <div style="margin-right:auto;display:flex;align-items:center;gap:6px">
              <label for="expensesPerPage" class="muted">Resultados por página:</label>
              <select id="expensesPerPage" class="btn-secondary" style="padding:6px 8px;border-radius:6px;border:1px solid #ddd">
                <option value="10">10</option>
                <option value="20" selected>20</option>
                <option value="50">50</option>
                <option value="100">100</option>
              </select>
            </div>
            <button id="expensesPrev" class="btn btn-secondary btn-sm">Anterior</button>
            <span id="expensesPageMeta" class="muted"></span>
            <button id="expensesNext" class="btn btn-secondary btn-sm">Siguiente</button>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
const apiExpenses = 'api/expenses.php';
const csrf = <?php echo json_encode($csrf, JSON_UNESCAPED_UNICODE); ?>;
const CURRENCY = { symbol: <?php echo json_encode($currSym, JSON_UNESCAPED_UNICODE); ?>, position: <?php echo json_encode($currPos, JSON_UNESCAPED_UNICODE); ?> };
const CAN_EDIT = <?php echo $canEdit ? 'true' : 'false' ?>;
function fmtCurrency(n){ const num = Number(n)||0; const v = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); return (CURRENCY.position==='right') ? (v + ' ' + CURRENCY.symbol) : (CURRENCY.symbol + v); }

let currentFilters = {};
let currentPage = 1;
let lastMeta = null;
let currentPerPage = 20;

async function fetchJson(url){
  try{
    const r = await fetch(url);
    const text = await r.text();
    try { return JSON.parse(text); }
    catch(e){ console.error('❌ Respuesta no JSON de', url); console.error('📄 Contenido:', text.substring(0,500)); return {success:false, message:'Respuesta no válida del servidor'}; }
  } catch(err){ console.error('❌ Error de red', url, err); return {success:false, message:'Error de red'}; }
}

async function loadExpenses(filters = {}, page = 1){
  const params = new URLSearchParams({...filters, page, per_page: currentPerPage});
  const res = await fetchJson(apiExpenses + '?' + params.toString());
  if(!res.success) {
    document.getElementById('expensesWrap').innerHTML = '<div style="color:red">Error al cargar egresos</div>';
    return;
  }
  lastMeta = res.meta || null;
  renderExpenses(res.data, lastMeta);
  updatePagination(lastMeta);
}

function renderExpenses(expenses, meta){
  if(!expenses.length){
    document.getElementById('expensesWrap').innerHTML = '<div class="muted">No hay egresos registrados</div>';
    const totalEl = document.getElementById('expensesTotal');
    if(totalEl) totalEl.innerHTML = '';
    return;
  }

  let html = `<table class="table-modern">
    <thead>
      <tr>
        <th>#</th>
        <th>Fecha</th>
        <th>Descripción</th>
        <th>Monto</th>
        <th>Método</th>
        <th>Recibo</th>
        <th>Usuario</th>
        ${CAN_EDIT ? '<th>Acciones</th>' : ''}
      </tr>
    </thead>
    <tbody>`;

  let totalSum = 0;
  expenses.forEach(exp => {
    totalSum += parseFloat(exp.amount);
    const notes = exp.notes ? `<br><small class="muted">${exp.notes}</small>` : '';
    let actions = '';
    if(CAN_EDIT){
      actions = `<td>
        <a href="expense_form.php?id=${exp.id}" title="Editar">
          <i class="bi bi-pencil"></i>
        </a>
        <a href="#" onclick="deleteExpense(${exp.id}, '${exp.description.replace(/'/g, "\\'")}'); return false;" style="margin-left:8px;color:#dc3545" title="Eliminar">
          <i class="bi bi-trash"></i>
        </a>
      </td>`;
    }
    html += `<tr>
      <td>${exp.id}</td>
      <td>${new Date(exp.date + 'T00:00:00').toLocaleDateString('es')}</td>
      <td>${exp.description}${notes}</td>
      <td style="font-weight:600;color:#dc3545">${fmtCurrency(exp.amount)}</td>
      <td>${exp.payment_method}</td>
      <td>${exp.receipt_number || '-'}</td>
      <td>${exp.user_name}</td>
      ${actions}
    </tr>`;
  });

  html += '</tbody></table>';
  document.getElementById('expensesWrap').innerHTML = html;
  
  const totalEl = document.getElementById('expensesTotal');
  if(meta && meta.filters_applied){
    const count = meta.total ?? expenses.length;
    const sum = (meta.sum_total ?? totalSum);
    totalEl.innerHTML = `Total filtrado: ${fmtCurrency(sum)} (${count} egreso${count !== 1 ? 's' : ''})`;
  } else if(meta && meta.total > 0){
    totalEl.innerHTML = `Total general: ${fmtCurrency(meta.sum_total)}`;
  } else {
    totalEl.innerHTML = '';
  }
}

async function deleteExpense(id, description){
  if(!confirm(`¿Eliminar el egreso "${description}"?`)) return;
  
  const res = await fetch(apiExpenses, {
    method: 'DELETE',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      'X-CSRF-Token': csrf
    },
    body: 'id=' + id
  });
  
  const data = await res.json();
  if(data.success){
    alert('Egreso eliminado');
    loadExpenses(currentFilters, currentPage);
  } else {
    alert('Error: ' + (data.message || 'No se pudo eliminar'));
  }
}

document.getElementById('btnFilter').addEventListener('click', ()=>{
  const date_from = document.getElementById('filterDateFrom').value;
  const date_to = document.getElementById('filterDateTo').value;
  const description = document.getElementById('filterDescription').value.trim();
  const payment_method = document.getElementById('filterPaymentMethod').value;
  
  currentFilters = {};
  if(date_from) currentFilters.date_from = date_from;
  if(date_to) currentFilters.date_to = date_to;
  if(description) currentFilters.description = description;
  if(payment_method) currentFilters.payment_method = payment_method;
  
  currentPage = 1;
  loadExpenses(currentFilters, currentPage);
});

document.getElementById('btnClear').addEventListener('click', ()=>{
  document.getElementById('filterDateFrom').value = '';
  document.getElementById('filterDateTo').value = '';
  document.getElementById('filterDescription').value = '';
  document.getElementById('filterPaymentMethod').value = '';
  currentFilters = {};
  currentPage = 1;
  loadExpenses({}, currentPage);
});

function updatePagination(meta){
  const prevBtn = document.getElementById('expensesPrev');
  const nextBtn = document.getElementById('expensesNext');
  const pageMeta = document.getElementById('expensesPageMeta');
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

document.getElementById('expensesPrev').addEventListener('click', ()=>{
  if(lastMeta && lastMeta.has_prev){
    currentPage = Math.max(1, (lastMeta.page || 1) - 1);
    loadExpenses(currentFilters, currentPage);
  }
});

document.getElementById('expensesNext').addEventListener('click', ()=>{
  if(lastMeta && lastMeta.has_next){
    currentPage = (lastMeta.page || 1) + 1;
    loadExpenses(currentFilters, currentPage);
  }
});

document.getElementById('expensesPerPage').addEventListener('change', (e)=>{
  const val = parseInt(e.target.value, 10) || 20;
  currentPerPage = val;
  currentPage = 1;
  loadExpenses(currentFilters, currentPage);
});

loadExpenses({}, currentPage);
</script>
</body>
</html>
