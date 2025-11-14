<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth();
require_permission('clients', 'view');

$canCreate = check_permission('clients', 'create');
$canEdit = check_permission('clients', 'edit');
$canDelete = is_admin(); // Solo admin puede eliminar

// Obtener todos los clientes
$stmt = $pdo->query('SELECT * FROM clients ORDER BY name');
$clients = $stmt->fetchAll();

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
    <title>Clientes - <?php echo h($company) ?></title>
  <?php echo favicon_tag() ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="layout">
        <?php include '_sidebar.php'; ?>

        <div class="main-content">
            <div class="top-bar">
                <h2 class="page-title">Gestión de Clientes</h2>
                <?php if(check_permission('clients','create')): ?>
                <a href="client_form.php" class="btn">
                    <i class="bi bi-plus-lg"></i> Nuevo Cliente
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
                                <th>RTN</th>
                                <th>Teléfono</th>
                                <th>Email</th>
                                <th>Dirección</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($clients as $client): ?>
                            <tr>
                                <td><?php echo h($client['id']) ?></td>
                                <td><?php echo h($client['name']) ?></td>
                                <td><?php echo h($client['document']) ?></td>
                                <td><?php echo h($client['phone']) ?></td>
                                <td><?php echo h($client['email']) ?></td>
                                <td><?php echo h($client['address']) ?></td>
                                <td>
                                    <?php if($canEdit): ?>
                                    <button class="btn btn-sm" onclick="editClient(<?php echo h(json_encode($client)) ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php if($canDelete): ?>
                                    <button class="btn btn-sm btn-danger" onclick="deleteClient(<?php echo $client['id'] ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($clients)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No hay clientes registrados</td>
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
            <h3 id="modalTitle">Nuevo Cliente</h3>
            <form id="clientForm" onsubmit="saveClient(event)">
                <input type="hidden" name="id" id="clientId">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token() ?>">
                
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" name="name" id="clientName" required maxlength="150" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>RTN</label>
                    <input type="text" name="document" id="clientDocument" maxlength="20" class="form-control">
                </div>

                <div class="form-group">
                    <label>Teléfono</label>
                    <input type="tel" name="phone" id="clientPhone" maxlength="50" class="form-control">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="clientEmail" maxlength="150" class="form-control">
                </div>

                <div class="form-group">
                    <label>Dirección</label>
                    <textarea name="address" id="clientAddress" class="form-control" rows="2"></textarea>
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
    function showForm(client = null) {
        document.getElementById('modal').style.display = 'flex';
        document.getElementById('modalTitle').textContent = client ? 'Editar Cliente' : 'Nuevo Cliente';
        document.getElementById('clientId').value = client ? client.id : '';
        document.getElementById('clientName').value = client ? client.name : '';
        document.getElementById('clientDocument').value = client ? client.document : '';
        document.getElementById('clientPhone').value = client ? client.phone : '';
        document.getElementById('clientEmail').value = client ? client.email : '';
        document.getElementById('clientAddress').value = client ? client.address : '';
    }

    function closeModal() {
        document.getElementById('modal').style.display = 'none';
    }

    function editClient(client) {
        showForm(client);
    }

    async function deleteClient(id) {
        if(!confirm('¿Está seguro de eliminar este cliente?')) return;
        
        try {
            const res = await fetch('api/clients.php', {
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

    async function saveClient(e) {
        e.preventDefault();
        const form = e.target;
        const data = new FormData(form);
        
        try {
            const res = await fetch('api/clients.php', {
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