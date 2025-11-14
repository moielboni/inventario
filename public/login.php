<?php
// public/login.php - formulario de login con protecciones básicas
ini_set('display_errors', 1);
error_reporting(E_ALL);

// start session and helpers using configured session_name
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
$config = require __DIR__ . '/../config.php';

// Debug: mostrar estado de sesión
error_log('Session ID: ' . session_id());
error_log('Session status: ' . session_status());

$err = '';
// simple rate limit: contar intentos en session por IP
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if(!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = [];
$now = time();
// limpiar intentos > 1 hour
foreach($_SESSION['login_attempts'] as $k => $ts) if($ts < $now - 3600) unset($_SESSION['login_attempts'][$k]);
$attempts = isset($_SESSION['login_attempts'][$ip]) ? $_SESSION['login_attempts'][$ip] : 0;

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if($attempts >= 10){
        $err = 'Demasiados intentos. Intente nuevamente más tarde.';
    } elseif(!$username || !$password){
        $err = 'Usuario y contraseña son requeridos.';
    } else {
        // validar formato básico
        if(strlen($username) > 80 || strlen($password) > 200){
            $err = 'Formato inválido.';
        } else {
            $stmt = $pdo->prepare('SELECT u.id, u.password, u.full_name, r.name AS role_name FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.username = ? AND u.is_active = 1 LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            if($user && password_verify($password, $user['password'])){
                // login success
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'] ?: $username;
                $_SESSION['role_name'] = $user['role_name'] ?? null;
                // reset attempts
                unset($_SESSION['login_attempts'][$ip]);
                
                // Debug: verificar que la sesión se guardó
                error_log('Login exitoso para usuario: ' . $username);
                error_log('SESSION data: ' . print_r($_SESSION, true));
                
                // Asegurar que la sesión se guarde
                session_write_close();
                
                header('Location: index.php');
                exit;
            } else {
                // registrar intento
                $_SESSION['login_attempts'][$ip] = $attempts + 1;
                $err = 'Credenciales inválidas.';
            }
        }
    }
}

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Login</title>
  <?php echo favicon_tag() ?>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>.login-wrap{max-width:420px;margin:60px auto}</style>
</head>
<body>
  <div class="container login-wrap">
    <div class="card">
      <h3>Iniciar sesión</h3>
      <?php if($err): ?><div style="color:#b00020;margin-bottom:12px"><?php echo htmlspecialchars($err) ?></div><?php endif; ?>
      <form method="post" action="">
        <div style="margin-bottom:8px">
          <label>Usuario</label><br>
          <input type="text" name="username" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" required>
        </div>
        <div style="margin-bottom:8px">
          <label>Contraseña</label><br>
          <input type="password" name="password" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px" required>
        </div>
        <div style="display:flex;gap:8px;align-items:center">
          <button class="btn" type="submit">Entrar</button>
          <a href="#">Recuperar contraseña</a>
        </div>
      </form>
    </div>
    <div style="margin-top:12px;text-align:center;color:var(--muted)">Usa el usuario admin (reemplaza contraseña en la DB)</div>
  </div>
</body>
</html>