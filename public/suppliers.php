<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_permission('suppliers');

// Obtener todos los proveedores
$stmt = $pdo->query('SELECT * FROM suppliers ORDER BY name');
$suppliers = $stmt->fetchAll();

// obtener nombre de la empresa para el título
$stmt = $pdo->prepare('SELECT value FROM settings WHERE `key` = ? LIMIT 1');
$stmt->execute(['company_name']);
$company = $stmt->fetchColumn() ?: 'Mi Empresa';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Proveedores - <?php echo h($company) ?></title>
  <?php echo favicon_tag() ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="layout">
        <?php include '_sidebar.php'; ?>

        <div class="main-content">
            <div class="top-bar">
                <h2 class="page-title">Proveedores</h2>
                <?php if(check_permission('suppliers','edit')): ?>
                <a href="supplier_form.php" class="btn">
                    <i class="bi bi-plus-lg"></i> Nuevo Proveedor
                </a>
                <?php endif; ?>
            </div>

            <div class="content-wrapper">
                <div class="card">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Contacto</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th>Dirección</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($suppliers as $sup): ?>
                        <tr>
                            <td><?php echo h($sup['id']) ?></td>
                            <td><?php echo h($sup['name']) ?></td>
                            <td><?php echo h($sup['contact_name']) ?></td>
                            <td><?php echo h($sup['phone']) ?></td>
                            <td><?php echo h($sup['email']) ?></td>
                            <td><?php echo h($sup['address']) ?></td>
                            <td>
                                <?php if(check_permission('suppliers','edit')): ?>
                                <a href="supplier_form.php?id=<?php echo $sup['id'] ?>" class="btn btn-sm">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button class="btn btn-sm btn-danger" onclick="deleteSupplier(<?php echo $sup['id'] ?>)">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($suppliers)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No hay proveedores registrados</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para crear/editar -->
    <div id="modal" class="modal" style="display:none">
        <div class="modal-content">
            <h3 id="modalTitle">Nuevo Proveedor</h3>
            <form id="supplierForm" onsubmit="saveSupplier(event)">
                <input type="hidden" name="id" id="supplierId">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token() ?>">
                
                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" name="name" id="supplierName" required maxlength="150" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Nombre de Contacto</label>
                    <input type="text" name="contact_name" id="supplierContact" maxlength="150" class="form-control">
                </div>

                <div class="form-group">
                    <label>Teléfono</label>
                    <input type="text" name="phone" id="supplierPhone" maxlength="50" class="form-control">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="supplierEmail" maxlength="150" class="form-control">
                </div>

                <div class="form-group">
                    <label>Dirección</label>
                    <textarea name="address" id="supplierAddress" class="form-control" rows="2"></textarea>
                </div>

                <div class="form-buttons">
                    <button type="submit" class="btn">Guardar</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Funciones para el modal
    function showForm(supplier = null) {
        document.getElementById('modal').style.display = 'flex';
        document.getElementById('modalTitle').textContent = supplier ? 'Editar Proveedor' : 'Nuevo Proveedor';
        document.getElementById('supplierId').value = supplier ? supplier.id : '';
        document.getElementById('supplierName').value = supplier ? supplier.name : '';
        document.getElementById('supplierContact').value = supplier ? supplier.contact_name : '';
        document.getElementById('supplierPhone').value = supplier ? supplier.phone : '';
        document.getElementById('supplierEmail').value = supplier ? supplier.email : '';
        document.getElementById('supplierAddress').value = supplier ? supplier.address : '';
    }

    function closeModal() {
        document.getElementById('modal').style.display = 'none';
    }

    function editSupplier(supplier) {
        showForm(supplier);
    }

    async function deleteSupplier(id) {
        if(!confirm('¿Está seguro de eliminar este proveedor?')) return;
        
        try {
            const res = await fetch('api/suppliers.php', {
                method: 'DELETE',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    id: id,
                    csrf_token: document.querySelector('[name="csrf_token"]').value
                })
            });
            const data = await res.json();
            if(data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error al eliminar');
            }
        } catch(e) {
            alert('Error al eliminar');
        }
    }

    async function saveSupplier(e) {
        e.preventDefault();
        const form = e.target;
        const data = new FormData(form);
        
        try {
            const res = await fetch('api/suppliers.php', {
                method: 'POST',
                body: data
            });
            const result = await res.json();
            if(result.success) {
                location.reload();
            } else {
                alert(result.message || 'Error al guardar');
            }
        } catch(e) {
            alert('Error al guardar');
        }
    }
    </script>
    <script src="assets/js/app.js"></script>
</body>
</html>