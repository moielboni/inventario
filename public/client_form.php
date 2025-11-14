<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();

$id = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
$client = null;

if($id) {
    // Editar existente
    require_permission('clients', 'edit');
    $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $client = $stmt->fetch();
} else {
    // Crear nuevo
    require_permission('clients', 'create');
}

$csrf = csrf_token();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo $client ? 'Editar' : 'Nuevo' ?> cliente</title>
  <?php echo favicon_tag() ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="layout">
        <?php include '_sidebar.php'; ?>

        <div class="main-content">
            <div class="top-bar">
                <h2 class="page-title"><?php echo $client ? 'Editar' : 'Nuevo' ?> cliente</h2>
                <div>
                    <a class="btn" href="clients.php">
                        <i class="bi bi-arrow-left"></i> Volver
                    </a>
                </div>
            </div>

            <div class="content-wrapper">
                <div class="card">
                    <form id="clientForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf ?>">
                        <?php if($client): ?>
                            <input type="hidden" name="id" value="<?php echo $client['id'] ?>">
                        <?php endif; ?>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Nombre *</label>
                                <input type="text" name="name" value="<?php echo h($client['name'] ?? '') ?>" required class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label>RTN</label>
                                <input type="text" name="document" value="<?php echo h($client['document'] ?? '') ?>" class="form-control">
                            </div>

                            <div class="form-group">
                                <label>Teléfono</label>
                                <input type="tel" name="phone" value="<?php echo h($client['phone'] ?? '') ?>" class="form-control">
                            </div>

                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" value="<?php echo h($client['email'] ?? '') ?>" class="form-control">
                            </div>

                            <div class="form-group" style="grid-column: 1 / -1">
                                <label>Dirección</label>
                                <textarea name="address" class="form-control"><?php echo h($client['address'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="form-buttons">
                            <button type="submit" class="btn">Guardar</button>
                            <a href="clients.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.getElementById('clientForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const form = new FormData(this);
        
        try {
            const res = await fetch('api/clients.php', {
                method: 'POST',
                body: form
            });
            const data = await res.json();
            if(data.success) {
                alert('Cliente guardado correctamente');
                window.location.href = 'clients.php';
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