<?php
// public/api/users.php - CRUD de usuarios (admin)
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth(); require_admin();

$method = $_SERVER['REQUEST_METHOD'];
if($method === 'GET'){
    // listado simple
    $stmt = $pdo->query('SELECT u.id, u.username, u.email, u.full_name, u.role_id, r.name AS role_name, u.is_active, u.created_at FROM users u LEFT JOIN roles r ON r.id = u.role_id ORDER BY u.id DESC');
    json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
}

if($method === 'POST'){
    $action = $_POST['action'] ?? 'save';
    $token = $_POST['csrf_token'] ?? '';
    if(!verify_csrf($token)) json_response(['success'=>false,'message'=>'CSRF inválido']);

    if($action === 'save'){
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $role_id = !empty($_POST['role_id']) ? (int)$_POST['role_id'] : null;
        $is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
        $password = $_POST['password'] ?? '';

        if(!$username) json_response(['success'=>false,'message'=>'Usuario requerido']);

        if($id){
            // update
            if($password){
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare('UPDATE users SET username=?, email=?, full_name=?, role_id=?, is_active=?, password=? WHERE id=?');
                $stmt->execute([$username,$email,$full_name,$role_id,$is_active,$hash,$id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET username=?, email=?, full_name=?, role_id=?, is_active=? WHERE id=?');
                $stmt->execute([$username,$email,$full_name,$role_id,$is_active,$id]);
            }
            json_response(['success'=>true,'message'=>'Usuario actualizado.']);
        } else {
            if(!$password) json_response(['success'=>false,'message'=>'Contraseña requerida para nuevo usuario']);
            // check unique username
            $s = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
            $s->execute([$username]);
            if($s->fetchColumn() > 0) json_response(['success'=>false,'message'=>'Usuario ya existe']);
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins = $pdo->prepare('INSERT INTO users (username,email,password,role_id,full_name,created_at) VALUES (?,?,?,?,?,NOW())');
            $ins->execute([$username,$email,$hash,$role_id,$full_name]);
            json_response(['success'=>true,'message'=>'Usuario creado.']);
        }
    }

    if($action === 'delete'){
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
        if(!$id) json_response(['success'=>false,'message'=>'ID inválido']);
        // prevent deleting self
        if($id == $_SESSION['user_id']) json_response(['success'=>false,'message'=>'No puedes borrarte a ti mismo']);
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        json_response(['success'=>true,'message'=>'Usuario eliminado']);
    }
}

json_response(['success'=>false,'message'=>'Método no soportado']);
