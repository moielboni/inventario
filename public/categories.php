<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_permission('categories');

// Obtener todas las categorías
$stmt = $pdo->query('SELECT * FROM categories ORDER BY name');
$categories = $stmt->fetchAll();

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
    <title>Categorías - <?php echo h($company) ?></title>
  <?php echo favicon_tag() ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="layout">
        <?php include '_sidebar.php'; ?>

        <div class="main-content">
            <div class="top-bar">
                <h2 class="page-title">Categorías</h2>
                <?php if(check_permission('categories','edit')): ?>
                <a href="category_form.php" class="btn">
                    <i class="bi bi-plus-lg"></i> Nueva Categoría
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
                            <th>Descripción</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($categories as $cat): ?>
                        <tr>
                            <td><?php echo h($cat['id']) ?></td>
                            <td><?php echo h($cat['name']) ?></td>
                            <td><?php echo h($cat['description']) ?></td>
                            <td>
                                <?php if(check_permission('categories','edit')): ?>
                                <a href="category_form.php?id=<?php echo $cat['id'] ?>" class="btn btn-sm">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button class="btn btn-sm btn-danger" onclick="deleteCategory(<?php echo $cat['id'] ?>)">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($categories)): ?>
                        <tr>
                            <td colspan="4" class="text-center">No hay categorías registradas</td>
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
            <h3 id="modalTitle">Nueva Categoría</h3>
            <form id="categoryForm" onsubmit="saveCategory(event)">
                <input type="hidden" name="id" id="categoryId">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token() ?>">
                
                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" name="name" id="categoryName" required maxlength="100" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Descripción</label>
                    <textarea name="description" id="categoryDescription" class="form-control" rows="3"></textarea>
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
    function showForm(category = null) {
        document.getElementById('modal').style.display = 'flex';
        document.getElementById('modalTitle').textContent = category ? 'Editar Categoría' : 'Nueva Categoría';
        document.getElementById('categoryId').value = category ? category.id : '';
        document.getElementById('categoryName').value = category ? category.name : '';
        document.getElementById('categoryDescription').value = category ? category.description : '';
    }

    function closeModal() {
        document.getElementById('modal').style.display = 'none';
    }

    function editCategory(category) {
        showForm(category);
    }

    async function deleteCategory(id) {
        if(!confirm('¿Está seguro de eliminar esta categoría?')) return;
        
        try {
            const res = await fetch('api/categories.php', {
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

    async function saveCategory(e) {
        e.preventDefault();
        const form = e.target;
        const data = new FormData(form);
        
        try {
            const res = await fetch('api/categories.php', {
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
</body>
</html>