<?php
// public/product_form.php - crear/editar producto
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
$config = require __DIR__ . '/../config.php';
$csrf = csrf_token();

$id = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;
if($id){
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
}

// margen de ganancia desde settings
$profitMargin = (float) setting('profit_margin_percent', 0);

// cargar categorías y proveedores para selects
$cats = $pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$sups = $pdo->query('SELECT id,name FROM suppliers ORDER BY name')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?php echo $product ? 'Editar' : 'Nuevo' ?> producto</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title"><?php echo $product ? 'Editar' : 'Nuevo' ?> producto</h2>
        <div>
          <a class="btn" href="products.php">Volver</a>
        </div>
      </div>

      <div class="content-wrapper">
        <div class="card">
        <form id="productForm">
          <input type="hidden" name="csrf_token" value="<?php echo $csrf ?>">
          <?php if($product): ?><input type="hidden" name="id" value="<?php echo $product['id'] ?>"><?php endif; ?>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div>
              <label>Código</label><input type="text" name="code" value="<?php echo h($product['code'] ?? '') ?>" required style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Nombre</label><input type="text" name="name" value="<?php echo h($product['name'] ?? '') ?>" required style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Categoría</label>
              <select name="category_id" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
                <option value="">--Seleccione--</option>
                <?php foreach($cats as $c): ?>
                  <option value="<?php echo $c['id'] ?>" <?php if(!empty($product['category_id']) && $product['category_id']==$c['id']) echo 'selected' ?>><?php echo h($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label>Proveedor</label>
              <select name="supplier_id" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
                <option value="">--Seleccione--</option>
                <?php foreach($sups as $s): ?>
                  <option value="<?php echo $s['id'] ?>" <?php if(!empty($product['supplier_id']) && $product['supplier_id']==$s['id']) echo 'selected' ?>><?php echo h($s['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
                <label>Costo</label><input type="number" step="0.01" name="cost" id="costInput" value="<?php echo !empty($product['cost']) && $product['cost'] != 0 ? h($product['cost']) : '' ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" placeholder="0.00">
            </div>
            <div>
              <label>Precio <span id="priceSuggestion" style="font-size:12px;color:#2c5f2d;font-weight:normal"></span></label>
                <input type="number" step="0.01" name="price" id="priceInput" value="<?php echo !empty($product['price']) && $product['price'] != 0 ? h($product['price']) : '' ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" placeholder="0.00">
            </div>

            <div style="display:none">
              <label>Stock</label><input type="number" name="stock"  value="<?php echo h($product['stock'] ?? '0') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" readonly >
            </div>
            <div>
              <label>Stock mínimo</label><input type="number" name="stock_min" value="<?php echo h($product['stock_min'] ?? '0') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>

            <div style="grid-column:1/3">
              <label>Descripción</label><textarea name="description" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px"><?php echo h($product['description'] ?? '') ?></textarea>
            </div>

            <div style="grid-column:1/3">
              <label>Imagen del producto (PNG/JPG, máx 2MB)</label>
              <input type="file" name="image" accept="image/png,image/jpeg" style="width:100%">
              <?php if(!empty($product['image'])): ?>
                <div style="margin-top:8px">
                  <img src="uploads/products/<?php echo h($product['image']) ?>" alt="Imagen" style="max-width:220px;max-height:160px;object-fit:contain;border:1px solid #eee;border-radius:6px;padding:4px;background:#fff">
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div style="margin-top:12px;display:flex;gap:8px">
            <button class="btn" type="submit">Guardar</button>
            <a class="btn" href="products.php">Cancelar</a>
          </div>
        </form>
      </div>
  </div>

  <script>
    // Auto-cálculo de precio a partir de costo y margen
    const PROFIT_MARGIN = <?php echo json_encode($profitMargin, JSON_UNESCAPED_UNICODE); ?>; // porcentaje
    const priceInput = document.getElementById('priceInput');
    const costInput = document.getElementById('costInput');
    const priceSuggestion = document.getElementById('priceSuggestion');
    
    function round2(n){ return Math.round((Number(n)||0) * 100) / 100; }
    
    function updatePriceSuggestion(){
      if(!priceInput || !costInput || !priceSuggestion) return;
      const cost = parseFloat(costInput.value) || 0;
      const margin = parseFloat(PROFIT_MARGIN) || 0;
      
      if(cost > 0 && margin > 0){
        const suggested = round2(cost * (1 + margin/100));
        priceSuggestion.textContent = `(Sugerido: ${suggested.toFixed(2)})`;
        // Siempre actualizar el precio al cambiar el costo
        priceInput.value = suggested.toFixed(2);
      } else {
        priceSuggestion.textContent = '';
      }
    }
    
    if(costInput){
      costInput.addEventListener('input', updatePriceSuggestion);
    }
    
    // Inicializar sugerencia al cargar
    updatePriceSuggestion();

    document.getElementById('productForm').addEventListener('submit', async function(e){
      e.preventDefault();
      const form = new FormData(this);
      form.append('action','save');
      
      try {
        const res = await fetch('api/products.php', {method:'POST', body: form});
        const contentType = res.headers.get('content-type');
        
        if (!contentType || !contentType.includes('application/json')) {
          const text = await res.text();
          console.error('Respuesta no JSON:', text);
          alert('Error del servidor. Revisa la consola para más detalles.');
          return;
        }
        
        const data = await res.json();
        if(data.success){ 
          alert(data.message || 'OK'); 
          window.location.href = 'products.php'; 
        } else {
          alert(data.message || 'Error');
        }
      } catch(error) {
        console.error('Error:', error);
        alert('Error al procesar la solicitud: ' + error.message);
      }
    });
  </script>
</body>
</html>