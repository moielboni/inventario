<?php
// public/settings.php - configuración de la empresa (admin)
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth(); require_admin();
$csrf = csrf_token();

// cargar settings en un array
$stmt = $pdo->query('SELECT `key`, `value` FROM settings');
$rows = $stmt->fetchAll();
$sets = [];
foreach($rows as $r) $sets[$r['key']] = $r['value'];

$logo = $sets['company_logo'] ?? '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Configuración</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title">Configuración</h2>
        <div>
          <a class="btn" href="index.php">Volver</a>
        </div>
      </div>

      <div class="content-wrapper">
        <div class="card" style="max-width:780px;margin:auto">
        <form id="settingsForm">
          <input type="hidden" name="csrf_token" value="<?php echo $csrf ?>">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div>
              <label>Nombre de la empresa</label>
              <input type="text" name="company_name" value="<?php echo h($sets['company_name'] ?? '') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Teléfono</label>
              <input type="text" name="company_phone" value="<?php echo h($sets['company_phone'] ?? '') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Dirección</label>
              <input type="text" name="company_address" value="<?php echo h($sets['company_address'] ?? '') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Email</label>
              <input type="email" name="company_email" value="<?php echo h($sets['company_email'] ?? '') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Impuesto (%)</label>
              <input type="number" step="0.01" name="tax_percent" value="<?php echo h($sets['tax_percent'] ?? '0') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Porcentaje de ganancia (%)</label>
              <input type="number" step="0.01" min="0" name="profit_margin_percent" value="<?php echo h($sets['profit_margin_percent'] ?? '') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" placeholder="Ej. 30 para 30%">
            </div>
            <div>
              <label>Moneda (símbolo)</label>
              <input type="text" name="currency_symbol" placeholder="$ / € / S/." value="<?php echo h($sets['currency_symbol'] ?? '') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Posición del símbolo</label>
              <select name="currency_position" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
                <?php $posVal = $sets['currency_position'] ?? 'left'; ?>
                <option value="left" <?php echo ($posVal==='left')?'selected':''; ?>>Izquierda (ej: $100.00)</option>
                <option value="right" <?php echo ($posVal==='right')?'selected':''; ?>>Derecha (ej: 100.00 $)</option>
              </select>
            </div>
            <div>
              <label>Logo (PNG/JPG, max 2MB)</label>
              <input type="file" name="logo" accept="image/png,image/jpeg" style="width:100%">
              <?php if($logo && file_exists(__DIR__ . '/uploads/' . $logo)): ?>
                <div style="margin-top:8px"><img src="uploads/<?php echo h($logo) ?>" style="max-height:80px"></div>
              <?php endif; ?>
            </div>
          </div>

          <div style="margin-top:12px;display:flex;gap:8px">
            <button class="btn" type="submit">Guardar</button>
            <a class="btn" href="index.php">Cancelar</a>
          </div>
        </form>
      </div>
  </div>

  <script>
    document.getElementById('settingsForm').addEventListener('submit', async function(e){
      e.preventDefault();
      const f = new FormData(this);
      const res = await fetch('api/settings.php', {method:'POST', body: f});
      const data = await res.json();
      if(data.success){ alert(data.message || 'Guardado'); window.location.reload(); }
      else alert(data.message || 'Error');
    });
  </script>
</body>
</html>