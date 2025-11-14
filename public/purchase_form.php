<?php
// public/purchase_form.php - registrar compra/entrada de inventario
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
$config = require __DIR__ . '/../config.php';
$csrf = csrf_token();

// cargar proveedores
$sups = $pdo->query('SELECT id,name FROM suppliers ORDER BY name')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Nueva Compra</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>.results{max-height:220px;overflow:auto;border:1px solid #eee;padding:8px;border-radius:6px}.product-row{display:flex;justify-content:space-between;padding:6px 4px;border-bottom:1px solid #f3f3f3;cursor:pointer}</style>
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title">Nueva Compra</h2>
        <div>
          <a class="btn" href="purchases.php">Volver</a>
        </div>
      </div>

      <div class="content-wrapper">
        <div class="card">
        <h4>Proveedor</h4>
        <select id="supplier_id" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
          <option value="">--Seleccione proveedor--</option>
          <?php foreach($sups as $s): ?>
            <option value="<?php echo $s['id'] ?>"><?php echo h($s['name']) ?></option>
          <?php endforeach; ?>
        </select>

        <div style="margin-top:8px">
          <label>Factura / Nº</label>
          <input id="invoice_number" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
        </div>

        <hr>
        <h4>Agregar productos</h4>
        <input id="q" placeholder="Código, nombre o barcode" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
        <div class="results" id="results"></div>

        <div id="itemsWrap" style="margin-top:12px">No hay items</div>

        <div style="margin-top:12px;display:flex;gap:8px">
          <button id="saveBtn" class="btn">Guardar compra</button>
          <a class="btn" href="purchases.php">Cancelar</a>
        </div>
      </div>
  </div>

<script>
const apiProducts = 'api/products.php';
const apiPurchases = 'api/purchases.php';
const csrf = '<?php echo $csrf ?>';
const CURRENCY = { symbol: <?php echo json_encode(currency_symbol(), JSON_UNESCAPED_UNICODE); ?>, position: <?php echo json_encode(currency_position(), JSON_UNESCAPED_UNICODE); ?> };
const PROFIT_MARGIN = <?php echo json_encode((float)setting('profit_margin_percent', 0), JSON_UNESCAPED_UNICODE); ?>; // porcentaje de ganancia
function fmtCurrency(n){ const num = Number(n)||0; const v = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); return (CURRENCY.position==='right') ? (v + ' ' + CURRENCY.symbol) : (CURRENCY.symbol + v); }
function round2(n){ return Math.round((Number(n)||0) * 100) / 100; }
function calcSuggestedPrice(cost){ return round2(cost * (1 + PROFIT_MARGIN/100)); }
let resultsEl = document.getElementById('results');
let items = [];

async function search(q){
  if(!q) { resultsEl.innerHTML=''; return; }
  const res = await fetch(apiProducts + '?q=' + encodeURIComponent(q));
  const data = await res.json();
  if(!data.success){ resultsEl.innerHTML = '<div style="color:red">Error</div>'; return; }
  renderResults(data.data);
}

function renderResults(rows){
  if(!rows.length){ resultsEl.innerHTML = '<div class="muted">Sin resultados</div>'; return; }
  resultsEl.innerHTML = '';
  rows.forEach(r=>{
    const div = document.createElement('div');
    div.className='product-row';
    div.dataset.id = r.id;
    div.dataset.name = r.name;
    div.dataset.price = r.cost;
    div.innerHTML = `<div><strong>${r.name}</strong><div style="font-size:12px;color:#666">Cod:${r.code} • Stock:${r.stock}</div></div><div style="font-size:12px;color:#2c5f2d;font-weight:600">Costo: ${Number(r.cost||0).toFixed(2)}</div>`;
    resultsEl.appendChild(div);
  });
  // Click en la fila para agregar
  document.querySelectorAll('.product-row').forEach(row=>row.addEventListener('click', onResultClick));
}

function addItem(id, name, price){
  const found = items.find(it=>it.product_id===id);
  if(found){ found.quantity += 1; found.subtotal = parseFloat((found.quantity * found.unit_cost).toFixed(2)); }
  else items.push({product_id:id, name:name, unit_cost:price, quantity:1, subtotal:price});
  renderItems();
}

function onResultClick(e){
  const row = e.currentTarget;
  const id = parseInt(row.dataset.id);
  const name = row.dataset.name;
  const price = parseFloat(row.dataset.price) || 0;
  addItem(id, name, price);
  // Limpiar resultados y búsqueda para agilizar captura
  resultsEl.innerHTML = '';
  const q = document.getElementById('q');
  if(q) q.value = '';
}

function renderItems(){
  if(!items.length){ document.getElementById('itemsWrap').innerHTML = '<div class="muted">No hay items</div>'; return; }
  let html = '<table class="table"><thead><tr><th>Producto</th><th>Cant</th><th>Costo unit</th><th>Precio sugerido</th><th>Sub</th><th></th></tr></thead><tbody>';
  items.forEach((it,idx)=>{
    const suggested = calcSuggestedPrice(it.unit_cost);
    html += `<tr>
      <td>${it.name}</td>
      <td><input type="number" data-idx="${idx}" class="qty" value="${it.quantity}" style="width:64px"></td>
      <td><input type="number" step="0.01" data-idx="${idx}" class="cost" value="${it.unit_cost}" style="width:100px"></td>
      <td style="color:#2c5f2d;font-weight:600">${fmtCurrency(suggested)}</td>
      <td>${fmtCurrency(it.subtotal)}</td>
      <td><a href="#" data-idx="${idx}" class="rm">X</a></td>
    </tr>`;
  });
  html += '</tbody></table>';
  document.getElementById('itemsWrap').innerHTML = html;
  document.querySelectorAll('.qty').forEach(i=>{
    i.addEventListener('change', onQtyChange);
    i.addEventListener('click', function(){ this.select(); });
    i.addEventListener('focus', function(){ this.select(); });
  });
  document.querySelectorAll('.cost').forEach(i=>{
    i.addEventListener('change', onCostChange);
    i.addEventListener('click', function(){ this.select(); });
    i.addEventListener('focus', function(){ this.select(); });
  });
  document.querySelectorAll('.rm').forEach(a=>a.addEventListener('click', onRemove));
}

function onQtyChange(e){ const idx = parseInt(this.dataset.idx); const v = parseInt(this.value) || 1; items[idx].quantity = v; items[idx].subtotal = parseFloat((items[idx].quantity * items[idx].unit_cost).toFixed(2)); renderItems(); }
function onCostChange(e){ const idx = parseInt(this.dataset.idx); const v = parseFloat(this.value) || 0; items[idx].unit_cost = v; items[idx].subtotal = parseFloat((items[idx].quantity * items[idx].unit_cost).toFixed(2)); renderItems(); }
function onRemove(e){ e.preventDefault(); const idx = parseInt(this.dataset.idx); items.splice(idx,1); renderItems(); }

document.getElementById('q').addEventListener('input', (e)=>{ const v = e.target.value; if(v.length>=2) search(v); else resultsEl.innerHTML=''; });

document.getElementById('saveBtn').addEventListener('click', async ()=>{
  const supplier_id = document.getElementById('supplier_id').value;
  if(!supplier_id){ alert('Seleccione un proveedor'); return; }
  if(!items.length){ alert('No hay items'); return; }
  const invoice_number = document.getElementById('invoice_number').value || '';
  const form = new FormData();
  form.append('csrf_token', csrf);
  form.append('supplier_id', supplier_id);
  form.append('invoice_number', invoice_number);
  form.append('items', JSON.stringify(items));
  const res = await fetch(apiPurchases, {method:'POST', body: form});
  const data = await res.json();
  if(data.success){ window.location.href = 'purchase_receipt.php?id=' + data.id; }
  else alert(data.message || 'Error al guardar compra');
});
</script>
</body>
</html>