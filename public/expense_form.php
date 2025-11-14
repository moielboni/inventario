<?php
// public/expense_form.php - Crear/editar egreso
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();

$id = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
$expense = null;

// Si hay ID, solo admin puede editar
if($id){
    require_admin();
    $stmt = $pdo->prepare('SELECT * FROM expenses WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $expense = $stmt->fetch();
    if(!$expense){
        header('Location: expenses.php');
        exit;
    }
} else {
    // Crear: verificar permiso
    require_permission('expenses', 'create');
}

$config = require __DIR__ . '/../config.php';
$csrf = csrf_token();
$pageTitle = $expense ? 'Editar Egreso' : 'Nuevo Egreso';
$isSeller = is_seller();
$isAdmin = is_admin();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?php echo $pageTitle ?></title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title"><?php echo $pageTitle ?></h2>
        <a class="btn" href="expenses.php">Volver</a>
      </div>

      <div class="content-wrapper">
        <div class="card">
          <form id="expenseForm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf ?>">
            <?php if($expense): ?>
            <input type="hidden" name="id" value="<?php echo $expense['id'] ?>">
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem">
              <div>
                <label>Descripción <span style="color:red">*</span></label>
                <input type="text" name="description" id="description" required value="<?php echo $expense ? h($expense['description']) : '' ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" placeholder="Ej: Pago de alquiler, Factura de luz">
              </div>

              <div>
                <label>Monto <span style="color:red">*</span></label>
                <input type="number" step="0.01" name="amount" id="amount" required value="<?php echo $expense ? h($expense['amount']) : '' ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" placeholder="0.00">
              </div>

              <div>
                <label>Fecha <span style="color:red">*</span></label>
                <input type="date" name="date" id="date" required value="<?php echo $expense ? h($expense['date']) : date('Y-m-d') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" <?php echo ($isSeller && !$expense) ? 'readonly' : '' ?>>
                <?php if($isSeller && !$expense): ?>
                <small class="muted">Los vendedores solo pueden registrar gastos del día actual</small>
                <?php endif; ?>
              </div>

              <div>
                <label>Método de pago</label>
                <select name="payment_method" id="payment_method" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
                  <option value="Efectivo" <?php echo ($expense && $expense['payment_method'] === 'Efectivo') ? 'selected' : '' ?>>Efectivo</option>
                  <option value="Tarjeta" <?php echo ($expense && $expense['payment_method'] === 'Tarjeta') ? 'selected' : '' ?>>Tarjeta</option>
                  <option value="Transferencia" <?php echo ($expense && $expense['payment_method'] === 'Transferencia') ? 'selected' : '' ?>>Transferencia</option>
                  <option value="Cheque" <?php echo ($expense && $expense['payment_method'] === 'Cheque') ? 'selected' : '' ?>>Cheque</option>
                </select>
              </div>

              <div>
                <label>Número de recibo/factura</label>
                <input type="text" name="receipt_number" id="receipt_number" value="<?php echo $expense ? h($expense['receipt_number']) : '' ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" placeholder="Opcional">
              </div>

              <div style="grid-column:1/-1">
                <label>Notas adicionales</label>
                <textarea name="notes" id="notes" rows="3" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" placeholder="Detalles adicionales (opcional)"><?php echo $expense ? h($expense['notes']) : '' ?></textarea>
              </div>
            </div>

            <div style="margin-top:1.5rem;display:flex;gap:8px">
              <button type="submit" class="btn">Guardar</button>
              <a class="btn btn-secondary" href="expenses.php">Cancelar</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

<script>
const apiExpenses = 'api/expenses.php';
const isEdit = <?php echo $expense ? 'true' : 'false' ?>;

document.getElementById('expenseForm').addEventListener('submit', async (e)=>{
  e.preventDefault();
  
  const formData = new FormData(e.target);
  
  const url = apiExpenses;
  const method = isEdit ? 'PUT' : 'POST';
  
  let body;
  let headers = {};
  
  if(method === 'POST'){
    body = formData;
  } else {
    // PUT: convertir FormData a URLSearchParams
    const params = new URLSearchParams();
    for(const [key, value] of formData.entries()){
      params.append(key, value);
    }
    body = params.toString();
    headers['Content-Type'] = 'application/x-www-form-urlencoded';
    headers['X-CSRF-Token'] = formData.get('csrf_token');
  }
  
  try{
    const res = await fetch(url, { method, headers, body });
    const data = await res.json();
    
    if(data.success){
      alert(data.message || 'Guardado exitosamente');
      window.location.href = 'expenses.php';
    } else {
      alert('Error: ' + (data.message || 'No se pudo guardar'));
    }
  } catch(err){
    console.error(err);
    alert('Error de conexión');
  }
});

// Auto-focus en descripción
document.getElementById('description').focus();
</script>
</body>
</html>
