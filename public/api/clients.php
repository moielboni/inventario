<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();

// permisos por método
$method = $_SERVER['REQUEST_METHOD'];
if($method === 'GET') {
    require_permission('clients', 'view');
} elseif($method === 'DELETE') {
    require_admin(); // Solo admin puede eliminar
} elseif($method === 'POST') {
    // POST puede ser create o edit, verificar según si hay ID
    $id = $_POST['id'] ?? null;
    if($id) {
        require_permission('clients', 'edit');
    } else {
        require_permission('clients', 'create');
    }
}

header('Content-Type: application/json; charset=utf-8');

// Verificar CSRF
$token = $_POST['csrf_token'] ?? '';
if(!verify_csrf($token)) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Token inválido']));
}

// Manejar DELETE
if($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    if(!$data || empty($data['id'])) {
        http_response_code(400);
        die(json_encode(['success' => false, 'message' => 'ID requerido']));
    }

    try {
        $stmt = $pdo->prepare('DELETE FROM clients WHERE id = ?');
        $stmt->execute([$data['id']]);
        echo json_encode(['success' => true]);
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al eliminar']);
    }
    exit;
}

// Manejar POST (crear/actualizar)
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $name = trim($_POST['name'] ?? '');
    $document = trim($_POST['document'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if(!$name) {
        http_response_code(400);
        die(json_encode(['success' => false, 'message' => 'Nombre requerido']));
    }

    try {
        if($id) {
            // Actualizar
            $stmt = $pdo->prepare('UPDATE clients SET name = ?, document = ?, phone = ?, email = ?, address = ? WHERE id = ?');
            $stmt->execute([$name, $document, $phone, $email, $address, $id]);
        } else {
            // Crear nuevo
            $stmt = $pdo->prepare('INSERT INTO clients (name, document, phone, email, address) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $document, $phone, $email, $address]);
        }
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        // Manejar error de duplicado
        if($e->getCode() == 23000) {
            echo json_encode(['success' => false, 'message' => 'Ya existe un cliente con ese documento']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al guardar']);
        }
    }
    exit;
}

// Método no permitido
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Método no permitido']);