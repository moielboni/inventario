<?php
// public/reset.php - cambiar contraseña mediante token
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';

$token = $_GET['token'] ?? '';
$err = ''; $info = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $token = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    if(!$token || !$password) $err = 'Token y contraseña requeridos';
    else {
        $stmt = $pdo->prepare('SELECT pr.id, pr.user_id, pr.expires_at, u.email FROM password_resets pr JOIN users u ON u.id = pr.user_id WHERE pr.token = ? LIMIT 1');
        $stmt->execute([$token]);
        $row = $stmt->fetch();
        if(!$row) $err = 'Token inválido';
        elseif(strtotime($row['expires_at']) < time()) $err = 'Token expirado';
        else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->beginTransaction();
            $u = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $u->execute([$hash, $row['user_id']]);
            $d = $pdo->prepare('DELETE FROM password_resets WHERE id = ?');
            $d->execute([$row['id']]);
            $pdo->commit();
            $info = 'Contraseña actualizada. Puede iniciar sesión.';
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Restablecer contraseña</title><?php echo favicon_tag() ?><link rel="stylesheet" href="assets/css/style.css"></head>
<body>
  <div class="container">
    <div class="card" style="max-width:480px;margin:40px auto">
      <h3>Restablecer contraseña</h3>
      <?php if($err): ?><div style="color:#b00020"><?php echo h($err) ?></div><?php endif; ?>
      <?php if($info): ?><div style="color:green"><?php echo h($info) ?></div><?php endif; ?>
      <?php if(!$info): ?>
      <form method="post">
        <input type="hidden" name="token" value="<?php echo h($token) ?>">
        <label>Nueva contraseña</label>
        <input type="password" name="password" required style="width:100%;padding:8px;margin-top:6px;border:1px solid #ddd;border-radius:6px">
        <div style="margin-top:12px"><button class="btn" type="submit">Cambiar contraseña</button></div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>