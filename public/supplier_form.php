<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
$csrf = csrf_token();

$id = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
$supplier = null;
if($id) {
    $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $supplier = $stmt->fetch();
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo $supplier ? 'Editar' : 'Nuevo' ?> proveedor</title>
  <?php echo favicon_tag() ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="layout">
        <?php include '_sidebar.php'; ?>

        <div class="main-content">
            <div class="top-bar">
                <h2 class="page-title"><?php echo $supplier ? 'Editar' : 'Nuevo' ?> proveedor</h2>
                <div>
                    <a class="btn" href="suppliers.php">
                        <i class="bi bi-arrow-left"></i> Volver
                    </a>
                </div>
            </div>

            <div class="content-wrapper">
                <div class="card">
                    <form id="supplierForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf ?>">
                        <?php if($supplier): ?>
                            <input type="hidden" name="id" value="<?php echo $supplier['id'] ?>">
                        <?php endif; ?>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Nombre</label>
                                <input type="text" name="name" value="<?php echo h($supplier['name'] ?? '') ?>" required class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label>Nombre de Contacto</label>
                                <input type="text" name="contact_name" value="<?php echo h($supplier['contact_name'] ?? '') ?>" class="form-control">
                            </div>

                            <div class="form-group">
                                <label>Teléfono</label>
                                <input type="text" name="phone" value="<?php echo h($supplier['phone'] ?? '') ?>" class="form-control">
                            </div>

                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" value="<?php echo h($supplier['email'] ?? '') ?>" class="form-control">
                            </div>

                            <div class="form-group" style="grid-column: 1 / -1">
                                <label>Dirección</label>
                                <textarea name="address" class="form-control"><?php echo h($supplier['address'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="form-buttons">
                            <button type="submit" class="btn">Guardar</button>
                            <a href="suppliers.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.getElementById('supplierForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const form = new FormData(this);
        
        try {
            const res = await fetch('api/suppliers.php', {
                method: 'POST',
                body: form
            });
            const data = await res.json();
            if(data.success) {
                alert('Proveedor guardado correctamente');
                window.location.href = 'suppliers.php';
            } else {
                alert(data.message || 'Error al guardar');
            }
        } catch(e) {
            alert('Error al guardar');
        }
    });
    </script>
</body>
</html>