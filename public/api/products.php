<?php
// public/api/products.php - API para CRUD de productos
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    require_permission('products', 'view');
} else {
    require_permission('products', 'edit');
}
if($method === 'GET'){
    // Listado con búsqueda q, paginado simple
    $q = $_GET['q'] ?? '';
    $sql = 'SELECT p.*, c.name AS category_name, s.name AS supplier_name FROM products p LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN suppliers s ON p.supplier_id = s.id';
    $params = [];
    if($q !== ''){
        $sql .= ' WHERE p.name LIKE ? OR p.code LIKE ? OR p.barcode LIKE ?';
        $like = "%" . $q . "%";
        $params = [$like, $like, $like];
    }
    $sql .= ' ORDER BY p.name LIMIT 100';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    json_response(['success' => true, 'data' => $rows]);
}

if($method === 'POST'){
    $action = $_POST['action'] ?? 'save';
    $token = $_POST['csrf_token'] ?? '';
    if(!verify_csrf($token)) json_response(['success'=>false,'message'=>'Token CSRF inválido']);

    if($action === 'save'){
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $code = trim($_POST['code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
        $price = (float)($_POST['price'] ?? 0);
        $cost = (float)($_POST['cost'] ?? 0);
        $stock_min = (int)($_POST['stock_min'] ?? 0);
        $description = $_POST['description'] ?? null;
        $uploadedImage = null;

        if($name === '' || $code === '') json_response(['success'=>false,'message'=>'Código y nombre son requeridos.']);

        // Manejar imagen si fue enviada
        if(!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE){
            $file = $_FILES['image'];
            if($file['error'] !== UPLOAD_ERR_OK) json_response(['success'=>false,'message'=>'Error al subir la imagen']);
            if($file['size'] > 2 * 1024 * 1024) json_response(['success'=>false,'message'=>'La imagen excede 2MB']);
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $ext = '';
            if($mime === 'image/png') $ext = 'png';
            elseif($mime === 'image/jpeg') $ext = 'jpg';
            else json_response(['success'=>false,'message'=>'Formato de imagen no permitido']);
            $dir = __DIR__ . '/../uploads/products';
            if(!is_dir($dir)) @mkdir($dir, 0777, true);
            $nameGen = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $dir . '/' . $nameGen;
            if(!move_uploaded_file($file['tmp_name'], $dest)) json_response(['success'=>false,'message'=>'No se pudo guardar la imagen']);
            $uploadedImage = $nameGen;
        }

        if($id){
            // Actualizar - solo obtener stock actual, no modificarlo
            $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
            $stmt->execute([$id]);
            $currentStock = $stmt->fetchColumn();
            
            // Actualizar campos básicos (sin modificar stock)
            $stmt = $pdo->prepare('UPDATE products SET code=?, name=?, category_id=?, supplier_id=?, price=?, cost=?, stock_min=?, description=? WHERE id=?');
            $stmt->execute([$code,$name,$category_id,$supplier_id,$price,$cost,$stock_min,$description,$id]);
            
            // Si hay imagen nueva, actualizar y eliminar anterior
            if($uploadedImage){
                // obtener imagen anterior
                $s = $pdo->prepare('SELECT image FROM products WHERE id = ?');
                $s->execute([$id]);
                $old = $s->fetchColumn();
                $u = $pdo->prepare('UPDATE products SET image=? WHERE id=?');
                $u->execute([$uploadedImage, $id]);
                if($old && file_exists(__DIR__ . '/../uploads/products/' . $old)) @unlink(__DIR__ . '/../uploads/products/' . $old);
            }
            json_response(['success'=>true,'message'=>'Producto actualizado.']);
        } else {
            // Verificar código único
            $s = $pdo->prepare('SELECT COUNT(*) FROM products WHERE code = ?');
            $s->execute([$code]);
            if($s->fetchColumn() > 0) json_response(['success'=>false,'message'=>'El código ya existe.']);

            // Crear nuevo producto con stock inicial en 0
            $stmt = $pdo->prepare('INSERT INTO products (code,name,category_id,supplier_id,price,cost,stock,stock_min,description) VALUES (?,?,?,?,?,?,0,?,?)');
            $stmt->execute([$code,$name,$category_id,$supplier_id,$price,$cost,$stock_min,$description]);
            $newId = $pdo->lastInsertId();
            if($uploadedImage){
                $u = $pdo->prepare('UPDATE products SET image=? WHERE id=?');
                $u->execute([$uploadedImage, $newId]);
            }
            json_response(['success'=>true,'message'=>'Producto creado.','id'=>$newId]);
        }
    }

    if($action === 'delete'){
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
        if(!$id) json_response(['success'=>false,'message'=>'ID inválido']);
        // Obtener imagen para eliminar archivo
        $s = $pdo->prepare('SELECT image FROM products WHERE id = ?');
        $s->execute([$id]);
        $oldImg = $s->fetchColumn();
        // Borrar registro
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
        // Eliminar archivo físico si existe
        if($oldImg){
            $path = __DIR__ . '/../uploads/products/' . $oldImg;
            if(file_exists($path)) @unlink($path);
        }
        json_response(['success'=>true,'message'=>'Producto eliminado.']);
    }
}

// Otros métodos no soportados
json_response(['success'=>false,'message'=>'Método no soportado']);
