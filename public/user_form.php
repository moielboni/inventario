<?php
// public/user_form.php - crear/editar usuario (admin only)
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
ensure_auth(); require_admin();
$csrf = csrf_token();
$id = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
$user = null;
if($id){ $stmt = $pdo->prepare('SELECT id, username, email, full_name, role_id, is_active FROM users WHERE id = ? LIMIT 1'); $stmt->execute([$id]); $user = $stmt->fetch(); }
$roles = $pdo->query('SELECT id,name FROM roles ORDER BY id')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?php echo $user ? 'Editar' : 'Nuevo' ?> usuario</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="layout">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
      <div class="top-bar">
        <h2 class="page-title"><?php echo $user ? 'Editar' : 'Nuevo' ?> usuario</h2>
        <div>
          <a class="btn" href="users.php">Volver</a>
        </div>
      </div>

      <div class="content-wrapper">
        <div class="card">
        <form id="userForm">
          <input type="hidden" name="csrf_token" value="<?php echo $csrf ?>">
          <?php if($user): ?><input type="hidden" name="id" value="<?php echo $user['id'] ?>"><?php endif; ?>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div>
              <label>Usuario</label>
              <input type="text" name="username" value="<?php echo h($user['username'] ?? '') ?>" required style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Email</label>
              <input type="email" name="email" value="<?php echo h($user['email'] ?? '') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Nombre completo</label>
              <input type="text" name="full_name" value="<?php echo h($user['full_name'] ?? '') ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Rol</label>
              <select name="role_id" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
                <?php foreach($roles as $r): ?>
                  <option value="<?php echo $r['id'] ?>" <?php if(!empty($user['role_id']) && $user['role_id']==$r['id']) echo 'selected' ?>><?php echo h($r['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label>Contraseña (<?php echo $user ? 'dejar en blanco para no cambiar' : 'requerida' ?>)</label>
              <input type="password" name="password" <?php echo $user ? '' : 'required' ?> style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
            </div>
            <div>
              <label>Activo</label>
              <select name="is_active" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px">
                <option value="1" <?php if(empty($user['is_active']) || $user['is_active']==1) echo 'selected' ?>>Si</option>
                <option value="0" <?php if(!empty($user['is_active']) && $user['is_active']==0) echo 'selected' ?>>No</option>
              </select>
            </div>
          </div>

          <div style="margin-top:12px;display:flex;gap:8px">
            <button class="btn" type="submit">Guardar</button>
            <a class="btn" href="users.php">Cancelar</a>
          </div>
        </form>
      </div>
  </div>

  <script>
    document.getElementById('userForm').addEventListener('submit', async function(e){
      e.preventDefault();
      const form = new FormData(this);
      form.append('action','save');
      const res = await fetch('api/users.php', {method:'POST', body: form});
      const data = await res.json();
      if(data.success){ alert(data.message || 'OK'); window.location.href = 'users.php'; }
      else alert(data.message || 'Error');
    });
  </script>
</body>
</html>