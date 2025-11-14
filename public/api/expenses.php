<?php
// api/expenses.php - CRUD de egresos
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();

$method = $_SERVER['REQUEST_METHOD'];

// GET: listar egresos con filtros y paginación
if($method === 'GET'){
    // Permiso: admin o vendedor con vista
    if(!is_admin()) require_permission('expenses','view');

    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    $description = $_GET['description'] ?? '';
    $payment_method = $_GET['payment_method'] ?? '';
    
    // paginación
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = (int)($_GET['per_page'] ?? 20);
    if($perPage < 1) $perPage = 20; 
    if($perPage > 100) $perPage = 100;
    $offset = ($page - 1) * $perPage;
    
    // filtros
    $where = ' WHERE 1=1';
    $params = [];

    // Si no es admin, solo ver sus propios egresos
    if(!is_admin()){
        $where .= ' AND e.user_id = ?';
        $params[] = $_SESSION['user_id'];
    }
    
    if(!empty($date_from)){
        $where .= ' AND e.date >= ?';
        $params[] = $date_from;
    }
    if(!empty($date_to)){
        $where .= ' AND e.date <= ?';
        $params[] = $date_to;
    }
    if(!empty($description)){
        $where .= ' AND e.description LIKE ?';
        $params[] = '%' . $description . '%';
    }
    if(!empty($payment_method)){
        $where .= ' AND e.payment_method = ?';
        $params[] = $payment_method;
    }
    
    // total de registros
    $countSql = 'SELECT COUNT(*) FROM expenses e' . $where;
    $cst = $pdo->prepare($countSql);
    $cst->execute($params);
    $total = (int)$cst->fetchColumn();
    
    // suma total
    $sumSql = 'SELECT COALESCE(SUM(e.amount),0) FROM expenses e' . $where;
    $sst = $pdo->prepare($sumSql);
    $sst->execute($params);
    $sumTotal = (float)$sst->fetchColumn();
    
    // datos paginados
    $dataSql = 'SELECT 
        e.id,
        e.description,
        e.amount,
        e.date,
        e.payment_method,
        e.receipt_number,
        e.notes,
        e.created_at,
        u.full_name as user_name
    FROM expenses e
    LEFT JOIN users u ON u.id = e.user_id' . $where . ' ORDER BY e.date DESC, e.id DESC LIMIT ? OFFSET ?';
    
    $dparams = $params;
    $dparams[] = $perPage;
    $dparams[] = $offset;
    
    $stmt = $pdo->prepare($dataSql);
    $stmt->execute($dparams);
    $expenses = $stmt->fetchAll();
    
    $totalPages = (int)ceil($total / $perPage);
    $filtersApplied = (!empty($date_from) || !empty($date_to) || !empty($description) || !empty($payment_method));
    
    json_response([
        'success' => true,
        'data' => $expenses,
        'meta' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_next' => $page < $totalPages,
            'has_prev' => $page > 1,
            'sum_total' => $sumTotal,
            'filters_applied' => $filtersApplied
        ]
    ]);
}

// POST: crear egreso
if($method === 'POST'){
    // Permisos: admin o vendedor con crear
    if(!is_admin()) require_permission('expenses','create');

    $token = $_POST['csrf_token'] ?? '';
    if(!verify_csrf($token)){
        json_response(['success' => false, 'message' => 'Token CSRF inválido']);
    }
    
    $description = trim($_POST['description'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $date = $_POST['date'] ?? date('Y-m-d');
    $payment_method = $_POST['payment_method'] ?? 'Efectivo';
    $receipt_number = trim($_POST['receipt_number'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    // validaciones
    if(empty($description)){
        json_response(['success' => false, 'message' => 'La descripción es obligatoria']);
    }
    if($amount <= 0){
        json_response(['success' => false, 'message' => 'El monto debe ser mayor a 0']);
    }
    if(empty($date)){
        json_response(['success' => false, 'message' => 'La fecha es obligatoria']);
    }

    // Regla de negocio: vendedores solo 1 egreso por día
    if(!is_admin()){
        $check = $pdo->prepare('SELECT COUNT(*) FROM expenses WHERE user_id = ? AND date = ?');
        $check->execute([$_SESSION['user_id'], $date]);
        if((int)$check->fetchColumn() >= 1){
            json_response(['success' => false, 'message' => 'Solo puede registrar 1 gasto por día']);
        }
    }
    
    $user_id = $_SESSION['user_id'];
    
    $sql = 'INSERT INTO expenses (user_id, description, amount, date, payment_method, receipt_number, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $description, $amount, $date, $payment_method, $receipt_number, $notes]);
    
    $expense_id = $pdo->lastInsertId();
    
    // log
    if(class_exists('Logger')){
        $logger = new Logger($pdo, $user_id);
        $logger->log('expense_create', json_encode(['id' => $expense_id, 'description' => $description, 'amount' => $amount]));
    }
    
    json_response(['success' => true, 'id' => $expense_id, 'message' => 'Egreso registrado exitosamente']);
}

// PUT: editar egreso (solo admin)
if($method === 'PUT'){
    require_admin();
    parse_str(file_get_contents("php://input"), $_PUT);
    
    // En este caso, también verificamos CSRF desde el header
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if(empty($csrf) || $csrf !== $_SESSION['csrf_token']){
        json_response(['success' => false, 'message' => 'Token CSRF inválido']);
    }
    
    $id = (int)($_PUT['id'] ?? 0);
    $description = trim($_PUT['description'] ?? '');
    $amount = (float)($_PUT['amount'] ?? 0);
    $date = $_PUT['date'] ?? '';
    $payment_method = $_PUT['payment_method'] ?? 'Efectivo';
    $receipt_number = trim($_PUT['receipt_number'] ?? '');
    $notes = trim($_PUT['notes'] ?? '');
    
    if($id <= 0){
        json_response(['success' => false, 'message' => 'ID inválido']);
    }
    if(empty($description)){
        json_response(['success' => false, 'message' => 'La descripción es obligatoria']);
    }
    if($amount <= 0){
        json_response(['success' => false, 'message' => 'El monto debe ser mayor a 0']);
    }
    
    $sql = 'UPDATE expenses SET description = ?, amount = ?, date = ?, payment_method = ?, receipt_number = ?, notes = ? WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$description, $amount, $date, $payment_method, $receipt_number, $notes, $id]);
    
    // log
    if(class_exists('Logger')){
        $logger = new Logger($pdo, $_SESSION['user_id']);
        $logger->log('expense_update', json_encode(['id' => $id, 'description' => $description, 'amount' => $amount]));
    }
    
    json_response(['success' => true, 'message' => 'Egreso actualizado exitosamente']);
}

// DELETE: eliminar egreso (solo admin)
if($method === 'DELETE'){
    require_admin();
    parse_str(file_get_contents("php://input"), $_DELETE);
    
    // Verificar CSRF desde header
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if(empty($csrf) || $csrf !== $_SESSION['csrf_token']){
        json_response(['success' => false, 'message' => 'Token CSRF inválido']);
    }
    
    $id = (int)($_DELETE['id'] ?? 0);
    
    if($id <= 0){
        json_response(['success' => false, 'message' => 'ID inválido']);
    }
    
    // obtener info antes de eliminar para el log
    $stmt = $pdo->prepare('SELECT description, amount FROM expenses WHERE id = ?');
    $stmt->execute([$id]);
    $expense = $stmt->fetch();
    
    if(!$expense){
        json_response(['success' => false, 'message' => 'Egreso no encontrado']);
    }
    
    $sql = 'DELETE FROM expenses WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    
    // log
    if(class_exists('Logger')){
        $logger = new Logger($pdo, $_SESSION['user_id']);
        $logger->log('expense_delete', json_encode(['id' => $id, 'description' => $expense['description'], 'amount' => $expense['amount']]));
    }
    
    json_response(['success' => true, 'message' => 'Egreso eliminado exitosamente']);
}

json_response(['success' => false, 'message' => 'Método no soportado']);
