<?php
// create_admin.php - script para crear usuario admin
require_once __DIR__ . '/src/db.php';

// datos del usuario a crear
$username = 'sexy1';           // cambiar si deseas otro usuario
$password = 'sexy01033';        // cambiar por una contraseña segura
$email = 'admin@sexy.com';  // cambiar por email real
$full_name = ' Administrador';  // cambiar por nombre real

try {
    // verificar si ya existe
    $check = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $check->execute([$username]);
    if($check->fetch()){
        die("Error: Usuario '$username' ya existe.\n");
    }

    // obtener rol admin (id=1)
    $role = $pdo->query('SELECT id FROM roles WHERE name = "admin" LIMIT 1')->fetch();
    if(!$role){
        die("Error: Rol 'admin' no existe. Importa schema.sql primero.\n");
    }

    // crear usuario
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare('INSERT INTO users (username, password, email, full_name, role_id, is_active, created_at) VALUES (?,?,?,?,?,1,NOW())');
    $stmt->execute([$username, $hash, $email, $full_name, $role['id']]);
    
    echo "Usuario '$username' creado exitosamente!\n";
    echo "ID: " . $pdo->lastInsertId() . "\n";
    echo "Password hash: $hash\n";
    echo "\nPuedes iniciar sesión en: http://localhost/inventario/public/login.php\n";

} catch (Exception $e) {
    die("Error: " . $e->getMessage() . "\n");
}