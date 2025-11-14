<?php
// public/api/cash_closure.php - API para cierre de caja
require_once __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/Logger.php';

ensure_auth();
require_admin();

$method = $_SERVER['REQUEST_METHOD'];


// GET: obtener datos para cierre o historial
if($method === 'GET'){
    $action = $_GET['action'] ?? 'summary';
    
    if($action === 'summary'){
        // Obtener resumen del día para el cierre
        $date = $_GET['date'] ?? date('Y-m-d');
        
        // Total de ventas del día por método de pago
        $sqlSales = "SELECT 
            COUNT(*) as sales_count,
            SUM(total) as total_sales,
            SUM(CASE WHEN payment_method = 'Efectivo' THEN total ELSE 0 END) as cash_sales,
            SUM(CASE WHEN payment_method = 'Tarjeta' THEN total ELSE 0 END) as card_sales,
            SUM(CASE WHEN payment_method IN ('Transferencia', 'Cheque') THEN total ELSE 0 END) as transfer_sales
            FROM sales 
            WHERE DATE(created_at) = ?";
        $stmtSales = $pdo->prepare($sqlSales);
        $stmtSales->execute([$date]);
        $salesData = $stmtSales->fetch(PDO::FETCH_ASSOC);
        
        // Total de egresos del día
        $sqlExpenses = "SELECT COALESCE(SUM(amount), 0) as total_expenses 
                        FROM expenses 
                        WHERE date = ?";
        $stmtExpenses = $pdo->prepare($sqlExpenses);
        $stmtExpenses->execute([$date]);
        $expensesData = $stmtExpenses->fetch(PDO::FETCH_ASSOC);
        
        // Verificar si ya existe un cierre para esta fecha
        $sqlExisting = "SELECT id FROM cash_closures WHERE closure_date = ? LIMIT 1";
        $stmtExisting = $pdo->prepare($sqlExisting);
        $stmtExisting->execute([$date]);
        $existingClosure = $stmtExisting->fetch(PDO::FETCH_ASSOC);
        
        json_response([
            'success' => true,
            'data' => [
                'date' => $date,
                'sales_count' => (int)($salesData['sales_count'] ?? 0),
                'total_sales' => (float)($salesData['total_sales'] ?? 0),
                'cash_sales' => (float)($salesData['cash_sales'] ?? 0),
                'card_sales' => (float)($salesData['card_sales'] ?? 0),
                'transfer_sales' => (float)($salesData['transfer_sales'] ?? 0),
                'total_expenses' => (float)($expensesData['total_expenses'] ?? 0),
                'expected_cash' => (float)($salesData['cash_sales'] ?? 0),
                'has_closure' => !empty($existingClosure),
                'closure_id' => $existingClosure['id'] ?? null
            ]
        ]);
    }
    
    if($action === 'history'){
        // Listar historial de cierres
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = max(10, min(100, (int)($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $perPage;
        
        $sqlCount = "SELECT COUNT(*) FROM cash_closures";
        $total = (int)$pdo->query($sqlCount)->fetchColumn();
        
        $sql = "SELECT c.*, u.full_name, u.username 
                FROM cash_closures c
                LEFT JOIN users u ON c.user_id = u.id
                ORDER BY c.closure_date DESC, c.created_at DESC
                LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$perPage, $offset]);
        $closures = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        json_response([
            'success' => true,
            'data' => $closures,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => ceil($total / $perPage),
                'has_prev' => $page > 1,
                'has_next' => $page < ceil($total / $perPage)
            ]
        ]);
    }
    
    if($action === 'details'){
        // Obtener detalles de un cierre específico
        $id = (int)($_GET['id'] ?? 0);
        if($id <= 0){
            json_response(['success' => false, 'message' => 'ID inválido']);
        }
        
        $sql = "SELECT c.*, u.full_name, u.username 
                FROM cash_closures c
                LEFT JOIN users u ON c.user_id = u.id
                WHERE c.id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $closure = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$closure){
            json_response(['success' => false, 'message' => 'Cierre no encontrado']);
        }
        
        // Obtener ventas del día del cierre
        $sqlSales = "SELECT id, customer_name, total, payment_method, created_at 
                     FROM sales 
                     WHERE DATE(created_at) = ?
                     ORDER BY created_at ASC";
        $stmtSales = $pdo->prepare($sqlSales);
        $stmtSales->execute([$closure['closure_date']]);
        $sales = $stmtSales->fetchAll(PDO::FETCH_ASSOC);
        
        // Obtener egresos del día del cierre
        $sqlExpenses = "SELECT id, description, amount, payment_method, created_at 
                        FROM expenses 
                        WHERE date = ?
                        ORDER BY created_at ASC";
        $stmtExpenses = $pdo->prepare($sqlExpenses);
        $stmtExpenses->execute([$closure['closure_date']]);
        $expenses = $stmtExpenses->fetchAll(PDO::FETCH_ASSOC);
        
        json_response([
            'success' => true,
            'data' => [
                'closure' => $closure,
                'sales' => $sales,
                'expenses' => $expenses
            ]
        ]);
    }
}

// POST: crear nuevo cierre de caja
if($method === 'POST'){
    $token = $_POST['csrf_token'] ?? '';
    if(!verify_csrf($token)){
        json_response(['success' => false, 'message' => 'Token CSRF inválido']);
    }
    
    $date = $_POST['date'] ?? date('Y-m-d');
    $actual_cash = (float)($_POST['actual_cash'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    
    // Verificar si ya existe un cierre para esta fecha
    $sqlCheck = "SELECT id FROM cash_closures WHERE closure_date = ?";
    $stmtCheck = $pdo->prepare($sqlCheck);
    $stmtCheck->execute([$date]);
    if($stmtCheck->fetch()){
        json_response(['success' => false, 'message' => 'Ya existe un cierre de caja para esta fecha']);
    }
    
    // Obtener datos del día
    $sqlSales = "SELECT 
        COUNT(*) as sales_count,
        SUM(total) as total_sales,
        SUM(CASE WHEN payment_method = 'Efectivo' THEN total ELSE 0 END) as cash_sales,
        SUM(CASE WHEN payment_method = 'Tarjeta' THEN total ELSE 0 END) as card_sales,
        SUM(CASE WHEN payment_method IN ('Transferencia', 'Cheque') THEN total ELSE 0 END) as transfer_sales
        FROM sales 
        WHERE DATE(created_at) = ?";
    $stmtSales = $pdo->prepare($sqlSales);
    $stmtSales->execute([$date]);
    $salesData = $stmtSales->fetch(PDO::FETCH_ASSOC);
    
    $sqlExpenses = "SELECT COALESCE(SUM(amount), 0) as total_expenses 
                    FROM expenses 
                    WHERE date = ?";
    $stmtExpenses = $pdo->prepare($sqlExpenses);
    $stmtExpenses->execute([$date]);
    $expensesData = $stmtExpenses->fetch(PDO::FETCH_ASSOC);
    
    $sales_count = (int)($salesData['sales_count'] ?? 0);
    $total_sales = (float)($salesData['total_sales'] ?? 0);
    $cash_sales = (float)($salesData['cash_sales'] ?? 0);
    $card_sales = (float)($salesData['card_sales'] ?? 0);
    $transfer_sales = (float)($salesData['transfer_sales'] ?? 0);
    $total_expenses = (float)($expensesData['total_expenses'] ?? 0);
    $expected_cash = $cash_sales;
    $difference = $actual_cash - $expected_cash;
    
    $user_id = $_SESSION['user_id'];
    
    $sqlInsert = "INSERT INTO cash_closures 
                  (user_id, closure_date, sales_count, total_sales, total_expenses, 
                   expected_cash, actual_cash, difference, cash_sales, card_sales, 
                   transfer_sales, notes) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmtInsert = $pdo->prepare($sqlInsert);
    $stmtInsert->execute([
        $user_id, $date, $sales_count, $total_sales, $total_expenses,
        $expected_cash, $actual_cash, $difference, $cash_sales, $card_sales,
        $transfer_sales, $notes
    ]);
    
    $closure_id = $pdo->lastInsertId();
    
    // Log
    if(class_exists('Logger')){
        $logger = new Logger($pdo, $user_id);
        $logger->log('cash_closure_create', json_encode([
            'id' => $closure_id, 
            'date' => $date, 
            'difference' => $difference
        ]));
    }
    
    json_response([
        'success' => true, 
        'id' => $closure_id, 
        'message' => 'Cierre de caja registrado exitosamente',
        'data' => [
            'expected_cash' => $expected_cash,
            'actual_cash' => $actual_cash,
            'difference' => $difference
        ]
    ]);
}

// DELETE: eliminar cierre (solo admin)
if($method === 'DELETE'){
    parse_str(file_get_contents("php://input"), $_DELETE);
    
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if(empty($csrf) || $csrf !== $_SESSION['csrf_token']){
        json_response(['success' => false, 'message' => 'Token CSRF inválido']);
    }
    
    $id = (int)($_DELETE['id'] ?? 0);
    if($id <= 0){
        json_response(['success' => false, 'message' => 'ID inválido']);
    }
    
    $sql = "DELETE FROM cash_closures WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    
    if(class_exists('Logger')){
        $logger = new Logger($pdo, $_SESSION['user_id']);
        $logger->log('cash_closure_delete', json_encode(['id' => $id]));
    }
    
    json_response(['success' => true, 'message' => 'Cierre eliminado exitosamente']);
}

json_response(['success' => false, 'message' => 'Acción no válida']);
