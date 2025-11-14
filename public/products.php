<?php
// public/products.php - listado y búsqueda de productos
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
$config = require __DIR__ . '/../config.php';
$csrf = csrf_token();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Productos</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    /* Modal sencillo para ampliar imágenes */
    .img-modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(0,0,0,.7);z-index:1000}
    .img-modal.open{display:flex}
    .img-modal img{max-width:90vw;max-height:90vh;border-radius:8px;box-shadow:0 10px 30px rgba(0,0,0,.6);background:#fff}
    .img-modal .close-btn{position:absolute;top:16px;right:16px;border:none;background:rgba(0,0,0,.4);color:#fff;width:36px;height:36px;border-radius:18px;font-size:22px;cursor:pointer}
    .img-modal .close-btn:hover{background:rgba(0,0,0,.6)}
    .prod-thumb{cursor:pointer}
  </style>
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title">Productos</h2>
        <div>
          <?php if(check_permission('products','edit')): ?>
            <a class="btn" href="product_form.php">Nuevo producto</a>
          <?php endif; ?>
          <a class="btn" href="index.php">Volver</a>
        </div>
      </div>

      <div class="content-wrapper">
        <div class="card">
        <div style="display:flex;gap:8px;margin-bottom:12px">
          <input id="q" placeholder="Buscar por nombre, código o barcode" style="flex:1;padding:8px;border:1px solid #ddd;border-radius:6px">
          <button id="searchBtn" class="btn">Buscar</button>
        </div>

        <div id="tableWrap"></div>
        <!-- Modal de imagen ampliada (movido arriba para que exista antes del script) -->
        <div id="imgModal" class="img-modal" aria-hidden="true">
          <button id="imgModalClose" type="button" class="close-btn" aria-label="Cerrar">&times;</button>
          <img id="imgModalImg" src="" alt="Imagen de producto" loading="lazy">
        </div>
      </div>
    </div>
  </div>
  <script>
    const baseApi = 'api/products.php';
    const csrf = '<?php echo $csrf ?>';
    const CURRENCY = { symbol: <?php echo json_encode(currency_symbol(), JSON_UNESCAPED_UNICODE); ?>, position: <?php echo json_encode(currency_position(), JSON_UNESCAPED_UNICODE); ?> };
    function fmtCurrency(n){ const num = Number(n)||0; const v = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); return (CURRENCY.position==='right') ? (v + ' ' + CURRENCY.symbol) : (CURRENCY.symbol + v); }

    async function fetchList(q=''){
      const url = baseApi + (q ? '?q=' + encodeURIComponent(q) : '');
      const res = await fetch(url);
      const data = await res.json();
      if(!data.success){ alert(data.message || 'Error'); return; }
      renderTable(data.data);
    }

    function renderTable(rows){
      if(!rows.length){ document.getElementById('tableWrap').innerHTML = '<div class="card">No hay productos</div>'; return; }
      let html = '<table class="table"><thead><tr><th>Img</th><th>#</th><th>Cod</th><th>Nombre</th><th>Cat</th><th>Prov</th><th>Stock</th><th>Precio</th><th></th></tr></thead><tbody>';
      rows.forEach(r=>{
        let actions = '';
        if(<?php echo json_encode(check_permission('products','edit')) ?>){
          actions = `<a href="product_form.php?id=${r.id}">Editar</a> | <a href="#" data-id="${r.id}" class="del">Eliminar</a>`;
        }
        const imgCell = r.image ? `<img class="prod-thumb" src="uploads/products/${r.image}" data-full="uploads/products/${r.image}" alt="Imagen" style="width:42px;height:42px;object-fit:cover;border-radius:4px;border:1px solid #eee;background:#fff">` : '<div style="width:42px;height:42px;border:1px dashed #ddd;border-radius:4px;background:#fafafa"></div>';
        html += `<tr><td>${imgCell}</td><td>${r.id}</td><td>${r.code}</td><td>${r.name}</td><td>${r.category_name||''}</td><td>${r.supplier_name||''}</td><td>${r.stock}</td><td>${fmtCurrency(r.price)}</td><td>${actions}</td></tr>`;
      });
      html += '</tbody></table>';
      document.getElementById('tableWrap').innerHTML = html;
      document.querySelectorAll('.del').forEach(a=>a.addEventListener('click', onDelete));
    }

    async function onDelete(e){
      e.preventDefault();
      if(!confirm('Eliminar este producto?')) return;
      const id = this.dataset.id;
      const form = new FormData();
      form.append('action','delete');
      form.append('id',id);
      form.append('csrf_token', csrf);
      const res = await fetch('api/products.php', {method:'POST', body: form});
      const data = await res.json();
      if(data.success){ fetchList(document.getElementById('q').value); }
      else alert(data.message || 'Error al eliminar');
    }

    document.getElementById('searchBtn').addEventListener('click', ()=>fetchList(document.getElementById('q').value));
    document.getElementById('q').addEventListener('keyup', (e)=>{ if(e.key === 'Enter') fetchList(e.target.value); });
    // Modal para imágenes
    const imgModal = (()=>{
      const modal = document.getElementById('imgModal');
      const modalImg = document.getElementById('imgModalImg');
      const closeBtn = document.getElementById('imgModalClose');
      if(!modal || !modalImg || !closeBtn){
        // Si por alguna razón no existe el modal, no interrumpir el resto del script
        return { open: ()=>{}, close: ()=>{} };
      }
      const open = (src)=>{ modalImg.src = src; modal.classList.add('open'); document.body.style.overflow='hidden'; };
      const close = ()=>{ modal.classList.remove('open'); modalImg.src=''; document.body.style.overflow=''; };
      closeBtn.addEventListener('click', close);
      modal.addEventListener('click', (e)=>{ if(e.target === modal) close(); });
      document.addEventListener('keydown', (e)=>{ if(e.key === 'Escape' && modal.classList.contains('open')) close(); });
      // delegación: click en miniatura
      document.getElementById('tableWrap').addEventListener('click', (e)=>{
        const img = e.target.closest('img.prod-thumb');
        if(img){ e.preventDefault(); open(img.dataset.full || img.src); }
      });
      return { open, close };
    })();

    // carga inicial
    fetchList();
  </script>
</body>
</html>