<?php
// public/sales_pos.php - Interfaz POS sencilla
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_permission('sales_pos');
$config = require __DIR__ . '/../config.php';
$csrf = csrf_token();
$user_name = $_SESSION['user_name'] ?? 'Usuario';
$currSym = currency_symbol();
$currPos = currency_position();
$taxPercent = (float)setting('tax_percent', 15); // Porcentaje de impuesto configurable
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Punto de Venta</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    /* Nuevo layout POS */
    .pos-container{display:flex;flex-direction:column;height:calc(100vh - 80px);gap:8px}
    .pos-top-bar{background:#fff;padding:10px;border-radius:6px;box-shadow:0 2px 4px rgba(0,0,0,.08)}
    .pos-search-row{display:grid;grid-template-columns:2fr 2fr 1fr;gap:8px;align-items:end}
    .pos-field{display:flex;flex-direction:column;gap:2px;position:relative}
    .pos-field label{font-size:13px;font-weight:600;color:#555}
    .pos-field input{padding:8px;border:1px solid #ddd;border-radius:5px;font-size:14px}
    .pos-field input:focus{outline:none;border-color:var(--primary,#0d6efd)}
    .pos-field small{color:#666;font-size:11px;font-style:italic}
    /* Compactar cabecera principal */
    .main-content .top-bar{padding:8px 12px}
    .main-content .page-title{font-size:18px;margin:0}
    .content-wrapper{padding-top:8px}
    
    /* Lista de resultados de búsqueda */
    .pos-results{position:relative}
  .results{position:absolute;top:100%;left:0;right:0;max-height:240px;overflow:auto;background:#fff;border:1px solid #ddd;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,.12);z-index:100;margin-top:4px;display:none}
    .results.open{display:block}
    .product-row{display:flex;gap:10px;align-items:center;padding:8px;border-bottom:1px solid #f0f0f0;cursor:pointer;transition:background .2s}
    .product-row:last-child{border-bottom:none}
  .prod-thumb{width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid #e0e0e0;background:#fff;flex-shrink:0}
    .prod-thumb.placeholder{border-style:dashed;background:#fafafa}
    .product-info{flex:1;min-width:0}
  .product-info strong{display:block;font-size:14px;color:#333;margin-bottom:2px}
  .product-info .meta{font-size:12px;color:#666}
  .product-price{font-size:15px;font-weight:700;color:#2c5f2d;white-space:nowrap}
    
    /* Tabla de productos agregados */
    .pos-cart{flex:1;background:#fff;padding:12px;border-radius:6px;box-shadow:0 2px 4px rgba(0,0,0,.08);display:flex;flex-direction:column;overflow:hidden}
    .pos-cart-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;padding-bottom:8px;border-bottom:2px solid #e0e0e0}
    .pos-cart-header h3{margin:0;font-size:16px;color:#333}
    .pos-cart-table{flex:1;overflow:auto;margin-bottom:8px}
    .cart-table{width:100%;border-collapse:collapse}
    .cart-table thead{position:sticky;top:0;background:#f8f9fa;z-index:1}
  .cart-table th{padding:4px 4px;text-align:left;font-size:11px;font-weight:600;color:#555;border-bottom:2px solid #dee2e6;line-height:1.2}
    .cart-table th.text-right{text-align:right}
  .cart-table td{padding:4px 4px;border-bottom:1px solid #f0f0f0;font-size:12px;line-height:1.2}
    .cart-table td.text-right{text-align:right}
    .cart-table tbody tr:hover{background:#f8f9fa}
  .cart-table .qty-input{width:50px;padding:4px;border:1px solid #ddd;border-radius:4px;text-align:center}
    .cart-table .remove-btn{color:#dc3545;cursor:pointer;font-size:16px;font-weight:700;padding:0 6px}
    .cart-table .remove-btn:hover{color:#a71d2a}
    
    /* Totales y acciones */
  .pos-cart-footer{border-top:2px solid #e0e0e0;padding-top:12px}
  .pos-totals{background:#f8f9fa;padding:12px;border-radius:6px;margin-bottom:12px}
  .pos-totals-row{display:flex;justify-content:space-between;padding:4px 0;font-size:14px}
  .pos-totals-row.highlight{font-size:18px;font-weight:700;color:#2c5f2d;padding-top:8px;border-top:2px solid #dee2e6}
  .pos-actions{display:flex;gap:6px}
  .pos-actions .btn{flex:1;padding:10px;font-size:15px;font-weight:600}
    
    /* Modal para ampliar imágenes */
    .img-modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(0,0,0,.7);z-index:1000}
    .img-modal.open{display:flex}
    .img-modal img{max-width:90vw;max-height:90vh;border-radius:8px;box-shadow:0 10px 30px rgba(0,0,0,.6);background:#fff}
    .img-modal .close-btn{position:absolute;top:16px;right:16px;border:none;background:rgba(0,0,0,.4);color:#fff;width:36px;height:36px;border-radius:18px;font-size:22px;cursor:pointer}
    .img-modal .close-btn:hover{background:rgba(0,0,0,.6)}
    
    /* Modal de pago */
    .payment-modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(0,0,0,.8);z-index:2000}
    .payment-modal.open{display:flex}
    .payment-modal-content{background:#fff;border-radius:12px;padding:32px;min-width:400px;max-width:500px;box-shadow:0 20px 60px rgba(0,0,0,.3)}
    .payment-modal h3{margin:0 0 24px 0;font-size:24px;text-align:center;color:#333}
    .payment-modal-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid #eee}
    .payment-modal-row:last-of-type{border-bottom:2px solid #333;margin-bottom:24px}
    .payment-modal-row label{font-size:18px;font-weight:600;color:#555}
    .payment-modal-row .value{font-size:28px;font-weight:700;color:#2c5f2d}
    .payment-modal-input{display:flex;flex-direction:column;gap:8px;margin-bottom:20px}
    .payment-modal-input label{font-size:16px;font-weight:600;color:#333}
    .payment-modal-input input{font-size:32px;padding:16px;border:2px solid #ddd;border-radius:8px;text-align:right;font-weight:700}
    .payment-modal-input input:focus{outline:none;border-color:#2c5f2d}
    .payment-modal-input select{font-size:24px;padding:12px;border:2px solid #ddd;border-radius:8px}
    .payment-modal-change{text-align:center;margin-bottom:24px;padding:20px;background:#f0f8f0;border-radius:8px}
    .payment-modal-change label{display:block;font-size:18px;color:#666;margin-bottom:8px}
    .payment-modal-change .amount{font-size:42px;font-weight:700;color:#0066cc}
    .payment-modal-actions{display:flex;gap:12px}
    .payment-modal-actions button{flex:1;padding:16px;font-size:18px;font-weight:600;border:none;border-radius:8px;cursor:pointer}
    .payment-modal-actions .btn-confirm{background:#2c5f2d;color:#fff}
    .payment-modal-actions .btn-confirm:hover{background:#1f4420}
    .payment-modal-actions .btn-cancel{background:#666;color:#fff}
    .payment-modal-actions .btn-cancel:hover{background:#555}
  </style>
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title">Punto de Venta</h2>
        <div class="muted"><?php echo h($user_name) ?></div>
      </div>

      <div class="content-wrapper">
        <div class="pos-container">
          <!-- Barra superior de búsqueda -->
          <div class="pos-top-bar">
            <div class="pos-search-row">
              <div class="pos-field pos-results">
                <label for="q">Buscar Producto</label>
                <input type="text" id="q" placeholder="Código, nombre o barcode" autocomplete="off">
                <div class="results" id="results"></div>
              </div>
              <div class="pos-field">
                <label for="client">Cliente</label>
                <input type="text" id="client" placeholder="Escriba o seleccione cliente" autocomplete="off">
                <input type="hidden" id="client_id">
                <div id="client-suggestions" class="suggestions-container" style="position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #ddd;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,.15);z-index:100;margin-top:4px;display:none;max-height:200px;overflow:auto"></div>
              </div>
              <div class="pos-field">
                <label for="rtn">RTN</label>
                <input type="text" id="rtn" placeholder="RTN o DNI del cliente">
              </div>
            </div>
          </div>

          <!-- Tabla de productos del carrito -->
          <div class="pos-cart">
            <div class="pos-cart-header">
              <h3>Productos en el Carrito</h3>
              <button id="clearCartBtn" class="btn btn-secondary btn-sm">🗑️ Limpiar</button>
            </div>
            
            <div class="pos-cart-table">
              <table class="cart-table" id="cartTable">
                <thead>
                  <tr>
                    <th>Producto</th>
                    <th style="width:90px" class="text-right">Precio</th>
                    <th style="width:90px" class="text-right">Cant.</th>
                    <th style="width:110px" class="text-right">Subtotal</th>
                    <th style="width:44px"></th>
                  </tr>
                </thead>
                <tbody id="cartBody">
                  <tr>
                    <td colspan="5" style="text-align:center;padding:28px;color:#999;font-size:13px">
                      No hay productos en el carrito
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            
            <div class="pos-cart-footer">
              <div class="pos-totals">
                <div class="pos-totals-row">
                  <span>Subtotal:</span>
                  <span id="subtotalAmount">$0.00</span>
                </div>
                <div class="pos-totals-row" style="font-size:13px;color:#666">
                  <span>Impuesto (<?php echo $taxPercent ?>%):</span>
                  <span id="taxAmount">$0.00</span>
                </div>
                <div class="pos-totals-row highlight">
                  <span>TOTAL:</span>
                  <span id="totalAmount">$0.00</span>
                </div>
              </div>
              
              <div class="pos-actions">
                <button id="invoiceBtn" class="btn btn-secondary">📄 Facturar</button>
                <button id="checkoutBtn" class="btn">💰 Cobrar</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Modal para ampliar imágenes -->
        <div id="imgModalPOS" class="img-modal" aria-hidden="true">
          <button id="imgModalPOSClose" type="button" class="close-btn" aria-label="Cerrar">&times;</button>
          <img id="imgModalPOSImg" src="" alt="Imagen de producto" loading="lazy">
        </div>
        
        <!-- Modal de pago -->
        <div id="paymentModal" class="payment-modal" aria-hidden="true">
          <div class="payment-modal-content">
            <h3>💰 Completar Pago</h3>
            <div class="payment-modal-row">
              <label>Total a pagar:</label>
              <span class="value" id="modalTotal">$0.00</span>
            </div>
            <div class="payment-modal-input">
              <label for="modalPaymentMethod">Método de pago:</label>
              <select id="modalPaymentMethod">
                <option value="Efectivo">Efectivo</option>
                <option value="Tarjeta">Tarjeta</option>
                <option value="Transferencia">Transferencia</option>
              </select>
            </div>
            <div class="payment-modal-input">
              <label for="modalAmountReceived">Monto recibido:</label>
              <input type="number" id="modalAmountReceived" step="0.01" min="0" autofocus>
            </div>
            <div class="payment-modal-change">
              <label>Cambio a devolver:</label>
              <div class="amount" id="modalChange">$0.00</div>
            </div>
            <div class="payment-modal-actions">
              <button type="button" class="btn-cancel" id="modalCancelBtn">Cancelar</button>
              <button type="button" class="btn-confirm" id="modalConfirmBtn">Confirmar Venta (Enter)</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
const apiProducts = 'api/products.php';
const apiSales = 'api/sales.php';
const apiClients = 'api/clients_search.php';
const csrf = '<?php echo $csrf ?>';
const CURRENCY = { symbol: <?php echo json_encode($currSym, JSON_UNESCAPED_UNICODE); ?>, position: <?php echo json_encode($currPos, JSON_UNESCAPED_UNICODE); ?> };
const TAX_PERCENT = <?php echo $taxPercent; ?>; // Porcentaje de impuesto desde configuración
const TAX_RATE = TAX_PERCENT / 100; // Tasa decimal (ej: 0.15 para 15%)
function fmtCurrency(n){ const num = Number(n)||0; const v = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); return (CURRENCY.position==='right') ? (v + ' ' + CURRENCY.symbol) : (CURRENCY.symbol + v); }
let resultsEl = document.querySelector('.results');
let clientResultsEl = document.getElementById('client-suggestions');
let cart = [];
let selectedClient = null; // Para guardar el cliente seleccionado

// Persistencia en localStorage
const CART_KEY = 'pos_cart_u_' + <?php echo json_encode($_SESSION['user_id'] ?? 'guest'); ?>;
const CLIENT_KEY = 'pos_client_u_' + <?php echo json_encode($_SESSION['user_id'] ?? 'guest'); ?>;
const PAYMENT_KEY = 'pos_payment_u_' + <?php echo json_encode($_SESSION['user_id'] ?? 'guest'); ?>;
function saveCart(){
  try{ localStorage.setItem(CART_KEY, JSON.stringify(cart)); }catch(e){ console.warn('No se pudo guardar el carrito', e); }
}
function loadCart(){
  try{
    const raw = localStorage.getItem(CART_KEY);
    if(raw){ const parsed = JSON.parse(raw); if(Array.isArray(parsed)){ cart = parsed; renderCart(); } }
  }catch(e){ console.warn('No se pudo cargar el carrito', e); }
}

function saveClientState(obj){
  try{ localStorage.setItem(CLIENT_KEY, JSON.stringify(obj||null)); }catch(e){ console.warn('No se pudo guardar el cliente', e); }
}
function loadClientState(){
  try{
    const raw = localStorage.getItem(CLIENT_KEY);
    if(!raw) return;
    const data = JSON.parse(raw);
    const clientInput = document.getElementById('client');
    const clientIdInput = document.getElementById('client_id');
    const rtnInput = document.getElementById('rtn');
    if(clientInput && data && typeof data === 'object'){
      clientInput.value = data.name || '';
      if(clientIdInput) clientIdInput.value = data.id || '';
      if(rtnInput) rtnInput.value = data.document || '';
      if(data.id && data.name){ selectedClient = {id: data.id, name: data.name, document: data.document || ''}; }
    }
  }catch(e){ console.warn('No se pudo cargar cliente', e); }
}

function savePayment(value){
  try{ localStorage.setItem(PAYMENT_KEY, value); }
  catch(e){ console.warn('No se pudo guardar método de pago', e); }
}
function getSavedPayment(){
  try{ return localStorage.getItem(PAYMENT_KEY) || 'Efectivo'; }
  catch(e){ return 'Efectivo'; }
}
function ensureDefaultPayment(){
  try{
    if(!localStorage.getItem(PAYMENT_KEY)) localStorage.setItem(PAYMENT_KEY, 'Efectivo');
  }catch(e){ /* ignore */ }
}

async function safeFetchJson(url, options={}){
  try{
    const res = await fetch(url, {headers:{'X-Requested-With':'XMLHttpRequest'}, ...options});
    const text = await res.text();
    try{ 
      return JSON.parse(text); 
    }
    catch(parseErr){ 
      console.error('❌ Respuesta no JSON de', url);
      console.error('📄 Contenido recibido:', text.substring(0, 500));
      alert('Error del servidor: La respuesta no es válida.\n\nRevisa la consola del navegador (F12) para más detalles.');
      return {success:false, message:'Respuesta no válida del servidor'}; 
    }
  }catch(err){ 
    console.error('❌ Error de red al llamar', url, err); 
    return {success:false, message:'Error de red'}; 
  }
}

async function search(q){
  if(!q) { resultsEl.innerHTML=''; return; }
  const data = await safeFetchJson(apiProducts + '?q=' + encodeURIComponent(q));
  if(!data || !data.success){ resultsEl.innerHTML = '<div style="color:red">Error</div>'; return; }
  renderResults(data.data || []);
}

function renderResults(rows){
  if(!rows.length){ 
    resultsEl.innerHTML = '<div style="padding:12px;color:#999;text-align:center">Sin resultados</div>'; 
    resultsEl.classList.add('open');
    return; 
  }
  resultsEl.innerHTML = '';
  rows.forEach(r=>{
    const div = document.createElement('div');
    div.className='product-row';
    div.dataset.id = r.id;
    div.dataset.name = r.name;
    div.dataset.price = r.price;
    div.dataset.image = r.image || '';
    
    const imgHtml = r.image ? `<img class="prod-thumb" src="uploads/products/${r.image}" data-full="uploads/products/${r.image}" alt="${(r.name||'').replace(/"/g,'&quot;')}">`
                             : `<div class="prod-thumb placeholder"></div>`;
    div.innerHTML = `
      ${imgHtml}
      <div class="product-info">
        <strong>${r.name}</strong>
        <div class="meta">Cod: ${r.code} • Stock: ${r.stock}</div>
      </div>
      <div class="product-price">${fmtCurrency(r.price)}</div>
    `;
    resultsEl.appendChild(div);
  });
  resultsEl.classList.add('open');
  
  // Agregar evento click a cada producto
  document.querySelectorAll('.product-row').forEach(row => {
    row.addEventListener('click', function(){
      const id = parseInt(this.dataset.id);
      const name = this.dataset.name;
      const price = parseFloat(this.dataset.price);
      const image = this.dataset.image;
      addToCart(id, name, price, image);
      
      // Limpiar búsqueda
      const qInput = document.getElementById('q');
      if(qInput) qInput.value = '';
      resultsEl.innerHTML = '';
      resultsEl.classList.remove('open');
    });
  });
}

function addToCart(id, name, priceWithTax, image){
  const productId = parseInt(id);
  const found = cart.find(it=>parseInt(it.product_id)===productId);
  if(found){ 
    found.quantity += 1; 
    found.subtotal = parseFloat((found.quantity * found.unit_price).toFixed(2)); 
  }
  else {
    cart.push({
      product_id:productId, 
      name:name, 
      unit_price:priceWithTax,
      quantity:1, 
      image:image,
      subtotal:priceWithTax
    });
  }
  renderCart();
}

function renderCart(){
  const tbody = document.getElementById('cartBody');
  if(!cart.length){ 
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:28px;color:#999;font-size:13px">No hay productos en el carrito</td></tr>';
    updateTotals();
    return;
  }
  
  let html = '';
  cart.forEach((it,idx)=>{
    html += `
      <tr>
        <td><strong>${it.name}</strong></td>
        <td class="text-right">${fmtCurrency(it.unit_price)}</td>
        <td class="text-right">
          <input type="number" data-idx="${idx}" class="qty-input" value="${it.quantity}" min="1">
        </td>
        <td class="text-right"><strong>${fmtCurrency(it.subtotal)}</strong></td>
        <td style="text-align:center">
          <span data-idx="${idx}" class="remove-btn" title="Eliminar">×</span>
        </td>
      </tr>`;
  });
  
  tbody.innerHTML = html;
  
  // Eventos
  document.querySelectorAll('.qty-input').forEach(i=>{
    i.addEventListener('change', onQtyChange);
    i.addEventListener('click', function(){ this.select(); });
    i.addEventListener('focus', function(){ this.select(); });
  });
  document.querySelectorAll('.remove-btn').forEach(a=>a.addEventListener('click', onRemove));
  
  updateTotals();
  saveCart();
}

function updateTotals(){
  const totals = calcTotals();
  document.getElementById('subtotalAmount').textContent = fmtCurrency(totals.subtotal);
  document.getElementById('taxAmount').textContent = fmtCurrency(totals.tax);
  document.getElementById('totalAmount').textContent = fmtCurrency(totals.total);
}

function onQtyChange(e){
  const idx = parseInt(this.dataset.idx);
  const v = parseInt(this.value) || 1;
  if(v<=0){ 
    if(confirm('¿Eliminar este producto?')){ 
      cart.splice(idx,1); 
    } else { 
      this.value=cart[idx].quantity; 
    } 
  }
  else { 
    cart[idx].quantity = v;
    cart[idx].subtotal = parseFloat((cart[idx].quantity * cart[idx].unit_price).toFixed(2));
  }
  renderCart();
}

function onRemove(e){ 
  const idx = parseInt(this.dataset.idx); 
  if(confirm('¿Quitar del carrito?')){ 
    cart.splice(idx,1); 
    renderCart(); 
  }
}

function calcTotals(){
  let subtotal = 0;
  cart.forEach(it=> subtotal += it.subtotal); // Subtotal = suma de precios del sistema
  subtotal = parseFloat(subtotal.toFixed(2));
  
  // Impuesto solo informativo (NO se suma al total)
  const taxBase = parseFloat((subtotal / (1 + TAX_RATE)).toFixed(2)); // Base imponible
  const tax = parseFloat((subtotal - taxBase).toFixed(2)); // Impuesto (solo info)
  const total = subtotal; // Total = Subtotal (no se suma el impuesto)
  
  return {subtotal, tax, total};
}

// Búsqueda de clientes
async function searchClients(q) {
  if(!q) { 
    if(clientResultsEl) clientResultsEl.style.display = 'none';
    return;
  }
  console.log('Buscando clientes:', q);
  const data = await safeFetchJson(apiClients + '?q=' + encodeURIComponent(q));
  console.log('Resultados de clientes:', data);
  if(!data || !data.success) {
    if(clientResultsEl) clientResultsEl.style.display = 'none';
    return;
  }
  renderClientResults(data.data || []);
}

function renderClientResults(clients) {
  if(!clientResultsEl) {
    console.error('clientResultsEl no existe');
    return;
  }
  
  if(!clients.length) {
    clientResultsEl.style.display = 'none';
    return;
  }

  let html = '';
  clients.forEach(client => {
    const safeName = (client.name || '').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    const safeDoc = (client.document || '').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    const extra = [client.document ? `RTN: ${client.document}` : '', client.phone ? `Tel: ${client.phone}` : ''].filter(Boolean).join(' • ');
    html += `<div class="client-row" style="padding:8px;cursor:pointer;border-bottom:1px solid #eee" data-id="${client.id}" data-name="${safeName}" data-document="${safeDoc}">
      <div><strong>${safeName}</strong></div>
      <div style="font-size:12px;color:#666">${extra}</div>
    </div>`;
  });

  clientResultsEl.innerHTML = html;
  clientResultsEl.style.display = 'block';

  // Agregar eventos click a cada fila
  document.querySelectorAll('.client-row').forEach(row => {
    row.addEventListener('click', () => {
      const clientDoc = row.getAttribute('data-document') || '';
      selectedClient = { id: parseInt(row.getAttribute('data-id')), name: row.getAttribute('data-name'), document: clientDoc };
      const clientInput = document.getElementById('client');
      if(clientInput){ clientInput.value = selectedClient.name; }
      const clientIdInput = document.getElementById('client_id');
      if(clientIdInput){ clientIdInput.value = selectedClient.id; }
      const rtnInput = document.getElementById('rtn');
      if(rtnInput){ rtnInput.value = clientDoc; }
      saveClientState(selectedClient);
      clientResultsEl.style.display = 'none';
    });
  });
}

async function generateInvoice(saleId, clientId, invoiceNumber) {
  const form = new FormData();
  form.append('csrf_token', csrf);
  form.append('sale_id', saleId);
  form.append('client_id', clientId);
  form.append('invoice_number', invoiceNumber);
  
  const data = await safeFetchJson('api/invoices.php', { method:'POST', body: form });
  if(data.success) {
    window.open('invoice_print.php?id=' + data.id + '&autoprint=1', '_blank', 'width=800,height=600');
  } else {
    alert(data.message || 'Error al generar factura');
  }
}

// eventos (con comprobaciones de existencia para evitar errores en tiempo de ejecución)
const qInput = document.getElementById('q');
if(qInput){
  qInput.addEventListener('input', (e)=>{ const v = e.target.value; if(v.length>=2) search(v); else resultsEl.innerHTML=''; });
  qInput.addEventListener('keydown', async (e)=>{
    if(e.key === 'Enter'){
      e.preventDefault();
      const code = e.target.value.trim();
      if(!code) return;
      // buscar producto por código exacto
      const data = await safeFetchJson(apiProducts + '?q=' + encodeURIComponent(code));
      if(data && data.success && data.data && data.data.length > 0){
        const product = data.data[0]; // tomar primer resultado
        const id = product.id;
        const name = product.name;
        const price = parseFloat(product.price);
        const image = product.image || '';
        const found = cart.find(it=>it.product_id===id);
        if(found){ found.quantity += 1; found.subtotal = parseFloat((found.quantity * found.unit_price).toFixed(2)); }
        else cart.push({product_id:id, name:name, unit_price:price, quantity:1, image:image, subtotal:price});
        renderCart();
        // limpiar input
        e.target.value = '';
        resultsEl.innerHTML='';
      } else {
        alert('Producto no encontrado');
      }
    }
  });
}

// Botón de facturar
const invoiceBtn = document.getElementById('invoiceBtn');
if(invoiceBtn) invoiceBtn.addEventListener('click', async () => {
  if(!cart.length) {
    alert('El carrito está vacío');
    return;
  }
  
  const customerInput = document.getElementById('client');
  const rtnInput = document.getElementById('rtn');
  const customerName = customerInput.value.trim();
  const customerDocument = rtnInput.value.trim();
  
  if(!customerName) {
    alert('Por favor ingrese el nombre del cliente');
    return;
  }
  
  // Obtener datos del cliente seleccionado
  const clientId = selectedClient ? selectedClient.id : null;
  
  if(!clientId) {
    const confirmManual = confirm('El cliente no está registrado en la base de datos.\n\n¿Desea facturar con:\nNombre: ' + customerName + '\nRTN: ' + (customerDocument || 'Sin RTN') + '?');
    if(!confirmManual) return;
  }
  
  // Primero procesamos la venta normal
  let paymentMethod = getSavedPayment();
  if(paymentMethod === 'Crédito') paymentMethod = 'Tarjeta';
  const form = new FormData();
  form.append('csrf_token', csrf);
  form.append('customer_name', customerName);
  form.append('customer_document', customerDocument);
  form.append('payment_method', paymentMethod);
  form.append('items', JSON.stringify(cart));
  
  const data = await safeFetchJson(apiSales, { method:'POST', body: form });
  if(!data.success) {
    alert(data.message || 'Error al procesar venta');
    return;
  }
  
  // Si el cliente está registrado, generar factura
  if(clientId) {
    // Generar número de factura (puedes ajustar el formato según necesites)
    const invoiceNumber = 'FAC-' + new Date().getFullYear() + '-' + String(Math.floor(Math.random() * 10000)).padStart(4, '0');
    
    // Generar la factura
    await generateInvoice(data.id, clientId, invoiceNumber);
  } else {
    // Si no está registrado, solo mostrar el ticket
    alert('Venta procesada exitosamente.\nNota: No se puede generar factura formal porque el cliente no está registrado en el sistema.');
    const ticketUrl = 'receipt.php?id=' + data.id;
    window.open(ticketUrl, '_blank', 'width=400,height=600');
  }
  
  // Limpiar carrito y cliente
  cart = [];
  renderCart();
  customerInput.value = '';
  if(rtnInput) rtnInput.value = '';
  selectedClient = null;
  try{ localStorage.removeItem(CART_KEY); }catch(e){}
  try{ localStorage.removeItem(CLIENT_KEY); }catch(e){}
});

// Agregar evento input para búsqueda de clientes (id actualizado: #client)
const clientInputEl = document.getElementById('client');
if(clientInputEl){
  clientInputEl.addEventListener('input', (e) => {
    const value = e.target.value;
    if(value.length >= 2) {
      searchClients(value);
    } else {
      if(clientResultsEl) clientResultsEl.style.display = 'none';
    }
    // al teclear guardamos solo el nombre y limpiamos id
    saveClientState({id: null, name: value});
  });
}

// Cerrar resultados al hacer click fuera
document.addEventListener('click', (e) => {
  const withinClient = e.target.closest('#client');
  const withinResults = e.target.closest('#client-suggestions');
  if (!withinClient && !withinResults) {
    if(clientResultsEl) clientResultsEl.style.display = 'none';
  }
});

const checkoutBtn = document.getElementById('checkoutBtn');
if(checkoutBtn) checkoutBtn.addEventListener('click', ()=>{
  if(!cart.length){ alert('Carrito vacío'); return; }
  
  // Calcular total
  const totals = calcTotals();
  
  // Abrir modal de pago
  openPaymentModal(totals.total);
});

// Modal de pago
function openPaymentModal(total){
  const modal = document.getElementById('paymentModal');
  const modalTotal = document.getElementById('modalTotal');
  const modalReceived = document.getElementById('modalAmountReceived');
  const modalChange = document.getElementById('modalChange');
  const modalPm = document.getElementById('modalPaymentMethod');
  
  if(!modal || !modalTotal || !modalReceived || !modalChange) return;
  
  // Configurar modal
  modalTotal.textContent = fmtCurrency(total);
  // Prefijar el monto recibido con el total para agilizar el cobro
  modalReceived.value = (Number(total) || 0).toFixed(2);
  // Con el monto igual al total, el cambio es 0 al abrir
  modalChange.textContent = fmtCurrency(0);
  if(modalPm){
    let saved = getSavedPayment();
    if(saved === 'Crédito') { saved = 'Tarjeta'; savePayment(saved); }
    modalPm.value = saved;
  }
  
  // Mostrar modal
  modal.classList.add('open');
  document.body.style.overflow = 'hidden';
  
  // Enfocar input
  setTimeout(() => modalReceived.focus(), 100);
  setTimeout(() => modalReceived.select(), 150);
}

function closePaymentModal(){
  const modal = document.getElementById('paymentModal');
  if(!modal) return;
  modal.classList.remove('open');
  document.body.style.overflow = '';
}

// Calcular cambio en tiempo real en el modal
document.addEventListener('DOMContentLoaded', ()=>{
  const modalReceived = document.getElementById('modalAmountReceived');
  const modalChange = document.getElementById('modalChange');
  const modalPm = document.getElementById('modalPaymentMethod');
  
  if(modalReceived && modalChange){
    modalReceived.addEventListener('input', ()=>{
      const totals = calcTotals();
      const received = parseFloat(modalReceived.value) || 0;
      const change = Math.max(0, received - totals.total);
      modalChange.textContent = fmtCurrency(change);
    });
  }
  
  // Botón cancelar
  const cancelBtn = document.getElementById('modalCancelBtn');
  if(cancelBtn){
    cancelBtn.addEventListener('click', closePaymentModal);
  }
  
  // Botón confirmar
  const confirmBtn = document.getElementById('modalConfirmBtn');
  if(confirmBtn){
    confirmBtn.addEventListener('click', processSale);
  }
  // Guardar método de pago si cambia
  if(modalPm){
    modalPm.addEventListener('change', ()=> savePayment(modalPm.value));
  }
  
  // Enter para confirmar
  const modalReceivedInput = document.getElementById('modalAmountReceived');
  if(modalReceivedInput){
    modalReceivedInput.addEventListener('keypress', (e)=>{
      if(e.key === 'Enter'){
        e.preventDefault();
        processSale();
      }
    });
  }
});

async function processSale(){
  const totals = calcTotals();
  const modalReceived = document.getElementById('modalAmountReceived');
  const received = modalReceived ? parseFloat(modalReceived.value) || 0 : totals.total;
  const change = Math.max(0, received - totals.total);
  
  // Validar que el monto recibido sea suficiente
  if(received < totals.total){
    alert('El monto recibido es menor que el total a pagar');
    return;
  }
  
  const clientEl = document.getElementById('client');
  const rtnEl = document.getElementById('rtn');
  const customer_name = (clientEl && clientEl.value) ? clientEl.value : 'Cliente';
  const customer_document = (rtnEl && rtnEl.value) ? rtnEl.value : '';
  const modalPm = document.getElementById('modalPaymentMethod');
  let payment_method = modalPm ? modalPm.value : getSavedPayment();
  if(payment_method === 'Crédito') payment_method = 'Tarjeta';
  savePayment(payment_method);
  
  const form = new FormData();
  form.append('csrf_token', csrf);
  form.append('customer_name', customer_name);
  form.append('customer_document', customer_document);
  form.append('payment_method', payment_method);
  form.append('amount_received', received.toFixed(2));
  form.append('change_amount', change.toFixed(2));
  form.append('items', JSON.stringify(cart));
  
  const data = await safeFetchJson(apiSales, {method:'POST', body: form});
  if(data.success){ 
    // Cerrar modal
    closePaymentModal();
    
    // Abrir ticket en nueva ventana y forzar impresión
    const ticketUrl = 'receipt.php?id=' + data.id + '&autoprint=1';
    window.open(ticketUrl, '_blank', 'width=400,height=600');
    
    // Limpiar carrito
    cart = [];
    renderCart();
    if(clientEl){ clientEl.value = ''; }
    if(rtnEl){ rtnEl.value = ''; }
    selectedClient = null;
    try{ localStorage.removeItem(CLIENT_KEY); }catch(e){}
    try{ localStorage.removeItem(CART_KEY); }catch(e){}
  }
  else {
    alert(data.message || 'Error al procesar venta');
  }
}

// Limpiar carrito manualmente
const clearBtn = document.getElementById('clearCartBtn');
if(clearBtn){
  clearBtn.addEventListener('click', ()=>{
    if(!confirm('¿Desea limpiar el carrito y el cliente?')) return;
    // limpiar carrito
    cart = [];
    renderCart();
    try{ localStorage.removeItem(CART_KEY); }catch(e){}
    // limpiar cliente
    const clientEl = document.getElementById('client');
    const clientIdEl = document.getElementById('client_id');
    const rtnEl = document.getElementById('rtn');
    if(clientEl) clientEl.value = '';
    if(clientIdEl) clientIdEl.value = '';
    if(rtnEl) rtnEl.value = '';
    selectedClient = null;
    if(clientResultsEl) clientResultsEl.style.display = 'none';
    try{ localStorage.removeItem(CLIENT_KEY); }catch(e){}
    // restablecer método de pago al valor por defecto (primera opción)
    // restablecer método de pago a 'Efectivo' por defecto
    savePayment('Efectivo');
  });
}

// Cargar carrito guardado al iniciar
loadCart();
loadClientState();
ensureDefaultPayment();

// No hay select de método de pago en el carrito; se maneja dentro del modal

// Modal de imágenes (POS)
(function(){
  const modal = document.getElementById('imgModalPOS');
  const modalImg = document.getElementById('imgModalPOSImg');
  const closeBtn = document.getElementById('imgModalPOSClose');
  if(!modal || !modalImg || !closeBtn) return;
  const open = (src)=>{ modalImg.src = src; modal.classList.add('open'); document.body.style.overflow='hidden'; };
  const close = ()=>{ modal.classList.remove('open'); modalImg.src=''; document.body.style.overflow=''; };
  closeBtn.addEventListener('click', close);
  modal.addEventListener('click', (e)=>{ if(e.target === modal) close(); });
  document.addEventListener('keydown', (e)=>{ if(e.key === 'Escape' && modal.classList.contains('open')) close(); });
  // Delegación: clic en miniaturas en resultados y carrito
  const openHandler = (e)=>{
    const img = e.target.closest('img.prod-thumb');
    if(img && img.dataset.full){ e.preventDefault(); open(img.dataset.full); }
  };
  const resultsEl = document.getElementById('results');
  const cartBodyEl = document.getElementById('cartBody');
  if(resultsEl) resultsEl.addEventListener('click', openHandler);
  if(cartBodyEl) cartBodyEl.addEventListener('click', openHandler);
})();
</script>
</body>
</html>