<?php
// public/index.php - dashboard mínimo
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ensure session is started with app defaults via helpers
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
// Debug: mostrar información de la sesión
error_log('Dashboard - Session ID: ' . session_id());
error_log('Dashboard - Session data: ' . print_r($_SESSION, true));
$config = require __DIR__ . '/../config.php';

// simple guard: if not logged redirect to login
if(empty($_SESSION['user_id'])){
    error_log('No hay sesión de usuario, redirigiendo a login');
    header('Location: login.php');
    exit;
}

// Debug: Usuario autenticado
error_log('Usuario autenticado: ' . $_SESSION['user_name']);

// obtener nombre de la empresa y logo
$settings = [];
$stmt = $pdo->query('SELECT `key`, `value` FROM settings WHERE `key` IN ("company_name", "company_logo")');
while($row = $stmt->fetch()){
    $settings[$row['key']] = $row['value'];
}
$company = $settings['company_name'] ?? 'Mi Empresa';
$logo = $settings['company_logo'] ?? '';

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard - <?php echo htmlspecialchars($company) ?></title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <!-- Main content -->
    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title">Panel de Control</h2>
        <div class="user-info">
          <span class="muted">Bienvenido, <?php echo h($_SESSION['user_name']) ?></span>
        </div>
      </div>

    <main style="margin-top:16px">
      <div class="grid">
        <?php
        // Consultar estadísticas
        // Ventas de hoy
        $stmt = $pdo->query("SELECT COUNT(*) as total, COALESCE(SUM(total), 0) as sum FROM sales WHERE DATE(created_at) = CURDATE()");
        $sales_today = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Productos con stock bajo
        $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= stock_min");
        $low_stock = $stmt->fetchColumn();
        
        // Total de productos
        $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1");
        $total_products = $stmt->fetchColumn();
        
        // Total de ventas del mes
        $stmt = $pdo->query("SELECT COALESCE(SUM(total), 0) as sum FROM sales WHERE MONTH(created_at) = MONTH(CURDATE())");
        $month_sales = $stmt->fetchColumn();
        ?>
        
                
        <div class="card">
          <h4>Stock bajo</h4>
          <div class="stat">
            <p class="number"><?php echo $low_stock ?></p>
            <p class="label">productos</p>
          </div>
          <?php if($low_stock > 0): ?>
            <a href="products.php?filter=low_stock" class="btn btn-sm">Ver lista</a>
          <?php endif; ?>
        </div>
        
        <div class="card">
          <h4>Productos</h4>
          <div class="stat">
            <p class="number"><?php echo $total_products ?></p>
            <p class="label">total en inventario</p>
          </div>
        </div>        
        </div>

      <div class="grid" style="margin-top:16px">
        <div class="card span-2">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <h4>Últimas ventas</h4>
            <?php if(check_permission('sales_pos','create')): ?>
              <a href="sales_pos.php" class="btn btn-sm">Nueva venta</a>
            <?php endif; ?>
          </div>
          <table class="table">
            <thead>
              <tr>
                <th>#</th>
                <th>Cliente</th>
                <th>Total</th>
                <th>Método</th>
                <th>Fecha</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php
              $stmt = $pdo->query("
                SELECT s.* 
                FROM sales s 
                ORDER BY s.created_at DESC 
                LIMIT 5
              ");
              $sales = $stmt->fetchAll();
              if($sales): foreach($sales as $sale): ?>
                <tr>
                  <td><?php echo $sale['id'] ?></td>
                  <td><?php echo h($sale['customer_name'] ?: 'Cliente general') ?></td>
                  <td><?php echo money($sale['total']) ?></td>
                  <td><?php echo h($sale['payment_method']) ?></td>
                  <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])) ?></td>
                  <td>
                    <a href="receipt.php?id=<?php echo $sale['id'] ?>" class="btn btn-sm">Ver</a>
                  </td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="6" class="text-center">No hay ventas registradas</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="card span-2">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <h4>Productos con bajo stock</h4>
            <?php if(check_permission('purchases','create')): ?>
              <a href="purchases.php" class="btn btn-sm">Nueva compra</a>
            <?php endif; ?>
          </div>
          <table class="table">
            <thead>
              <tr>
                <th>Producto</th>
                <th>Stock</th>
                <th>Mínimo</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $stmt = $pdo->query("
                SELECT * FROM products 
                WHERE stock <= stock_min 
                ORDER BY stock/stock_min ASC 
                LIMIT 5
              ");
              $products = $stmt->fetchAll();
              if($products): foreach($products as $product): 
                $stock_ratio = $product['stock'] / $product['stock_min'];
                $status_class = $stock_ratio <= 0.5 ? 'danger' : 'warning';
              ?>
                <tr>
                  <td><?php echo h($product['name']) ?></td>
                  <td><?php echo $product['stock'] ?></td>
                  <td><?php echo $product['stock_min'] ?></td>
                  <td><span class="badge <?php echo $status_class ?>">Bajo stock</span></td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="4" class="text-center">No hay productos con bajo stock</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>

      <div class="content-wrapper">
        <?php /* Aquí va el contenido del dashboard... */ ?>
      </div>
    </div>
  </div>
  <script>
    window.APP_CURRENCY = { symbol: <?php echo json_encode(currency_symbol(), JSON_UNESCAPED_UNICODE); ?>, position: <?php echo json_encode(currency_position(), JSON_UNESCAPED_UNICODE); ?> };
  </script>
  <script src="assets/js/app.js"></script>
</body>
</html>