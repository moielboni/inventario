<?php
// public/users.php - listado de usuarios (admin only)
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth(); require_admin();

$stmt = $pdo->query('SELECT u.id, u.username, u.email, u.full_name, r.name AS role_name, u.is_active, u.created_at FROM users u LEFT JOIN roles r ON r.id = u.role_id ORDER BY u.id DESC');
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Usuarios</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title">Usuarios</h2>
        <div>
          <a class="btn" href="user_form.php">Nuevo usuario</a>
          <a class="btn" href="index.php">Volver</a>
        </div>
      </div>

      <div class="content-wrapper">
        <div class="card">
        <table class="table"><thead><tr><th>#</th><th>Usuario</th><th>Nombre</th><th>Email</th><th>Rol</th><th>Activo</th><th>Creado</th><th></th></tr></thead><tbody>
        <?php if(!$rows): ?>
          <tr><td colspan="8">No hay usuarios</td></tr>
        <?php else: foreach($rows as $r): ?>
          <tr>
            <td><?php echo $r['id'] ?></td>
            <td><?php echo h($r['username']) ?></td>
            <td><?php echo h($r['full_name']) ?></td>
            <td><?php echo h($r['email']) ?></td>
            <td><?php echo h($r['role_name']) ?></td>
            <td><?php echo $r['is_active'] ? 'Si' : 'No' ?></td>
            <td><?php echo $r['created_at'] ?></td>
            <td><a href="user_form.php?id=<?php echo $r['id'] ?>">Editar</a> | <a href="#" data-id="<?php echo $r['id'] ?>" class="del">Borrar</a></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody></table>
      </div>
  </div>

  <script>
    document.querySelectorAll('.del').forEach(a=>a.addEventListener('click', async function(e){ e.preventDefault(); if(!confirm('Borrar usuario?')) return; const id = this.dataset.id; const form = new FormData(); form.append('action','delete'); form.append('id', id); form.append('csrf_token', '<?php echo csrf_token() ?>'); const res = await fetch('api/users.php', {method:'POST', body: form}); const data = await res.json(); if(data.success) window.location.reload(); else alert(data.message || 'Error'); }));
  </script>
</body>
</html>