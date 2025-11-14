<?php
// public/forgot.php - solicitar reseteo de contraseña (muestra token - integrar email en producción)
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';

$err = '';
$info = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $email = trim($_POST['email'] ?? '');
    if(!$email) $err = 'Email requerido';
    else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $u = $stmt->fetch();
        if(!$u) {
            $err = 'No se encontró un usuario con ese email.';
        } else {
            // crear tabla de password_resets si no existe
            $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, token VARCHAR(128) NOT NULL, expires_at DATETIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
            $token = bin2hex(random_bytes(24));
            $expires = date('Y-m-d H:i:s', time() + 3600);
            $ins = $pdo->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (?,?,?)');
            $ins->execute([$u['id'], $token, $expires]);
            // En producción enviar por email. Aquí devolvemos token para pruebas.
            $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
            $resetLink = $baseUrl . '/reset.php?token=' . $token;
            $info = "✓ Token generado exitosamente\n\n";
            $info .= "IMPORTANTE: Este sistema NO envía emails (modo desarrollo).\n\n";
            $info .= "COPIA Y PEGA este enlace en tu navegador:\n\n";
            $info .= $resetLink . "\n\n";
            $info .= "O copia solo el token:\n" . $token . "\n\n";
            $info .= "El token expirará en 1 hora.";
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Recuperar contraseña</title><?php echo favicon_tag() ?><link rel="stylesheet" href="assets/css/style.css"></head>
<body>
  <div class="container">
    <div class="card" style="max-width:600px;margin:40px auto;padding:2rem">
      <h3>Recuperar contraseña</h3>
      <?php if($err): ?><div style="color:#b00020;padding:12px;background:#ffebee;border-radius:6px;margin:12px 0"><?php echo h($err) ?></div><?php endif; ?>
      <?php if($info): ?>
        <div style="color:#1b5e20;padding:16px;background:#e8f5e9;border-radius:6px;margin:12px 0;white-space:pre-wrap;font-family:monospace;font-size:14px;line-height:1.6;border-left:4px solid #4caf50"><?php echo h($info) ?></div>
      <?php endif; ?>
      <?php if(!$info): ?>
      <form method="post">
        <label style="font-weight:500">Email registrado</label>
        <input type="email" name="email" required style="width:100%;padding:10px;margin-top:8px;border:1px solid #ddd;border-radius:6px;font-size:14px">
        <div style="margin-top:16px">
          <button class="btn" type="submit" style="width:100%;padding:12px">Generar token de recuperación</button>
        </div>
        <div style="margin-top:12px;text-align:center">
          <a href="login.php" style="color:#666;font-size:14px">Volver al inicio de sesión</a>
        </div>
      </form>
      <?php else: ?>
        <div style="margin-top:16px;text-align:center">
          <a href="login.php" class="btn btn-secondary">Volver al inicio de sesión</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>