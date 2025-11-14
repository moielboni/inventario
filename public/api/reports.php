<?php
// public/api/reports.php - datos para reportes
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();
require_permission('reports','view');

$type = $_GET['type'] ?? 'daily';
if($type === 'daily'){
    // últimos 30 días
    $stmt = $pdo->prepare("SELECT DATE(created_at) AS day, SUM(total) AS total FROM sales WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY DATE(created_at) ORDER BY DATE(created_at)");
    $stmt->execute();
    $rows = $stmt->fetchAll();
    $out = [];
    // build continuous labels
    $period = new DatePeriod(new DateTime('-29 days'), new DateInterval('P1D'), 30);
    foreach($period as $d){
        $label = $d->format('Y-m-d');
        $out[$label] = ['label'=>$label,'total'=>'0.00'];
    }
    foreach($rows as $r) $out[$r['day']] = ['label'=>$r['day'],'total'=>$r['total']];
    json_response(['success'=>true,'data'=>array_values($out)]);
}

if($type === 'monthly'){
    // últimos 12 meses
    $stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, SUM(total) AS total FROM sales WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY month");
    $stmt->execute();
    json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
}

if($type === 'top_products'){
    $limit = !empty($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $stmt = $pdo->prepare("SELECT p.id, p.code, p.name, SUM(si.quantity) AS total_sold, SUM(si.subtotal) AS revenue FROM sale_items si JOIN products p ON p.id = si.product_id GROUP BY p.id, p.code, p.name ORDER BY total_sold DESC LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
}

if($type === 'low_stock'){
    $stmt = $pdo->query('SELECT id, code, name, stock, stock_min FROM low_stock_products');
    json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
}

if($type === 'month_sales'){
    if(!is_admin()){
        json_response(['success'=>false,'message'=>'Acceso denegado']);
    }
    
    $filter = $_GET['filter'] ?? 'current'; // 'current', 'day', 'year', 'month'
    $year = !empty($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
    $month = !empty($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
    $date = !empty($_GET['date']) ? $_GET['date'] : date('Y-m-d');
    
    $sql = '';
    $params = [];
    
    if($filter === 'current'){
        // Mes actual
        $sql = "SELECT COALESCE(SUM(total), 0) as sum FROM sales WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
    } elseif($filter === 'day'){
        // Día específico
        $sql = "SELECT COALESCE(SUM(total), 0) as sum FROM sales WHERE DATE(created_at) = ?";
        $params = [$date];
    } elseif($filter === 'year'){
        // Todo un año específico
        $sql = "SELECT COALESCE(SUM(total), 0) as sum FROM sales WHERE YEAR(created_at) = ?";
        $params = [$year];
    } elseif($filter === 'month'){
        // Mes específico de un año
        $sql = "SELECT COALESCE(SUM(total), 0) as sum FROM sales WHERE YEAR(created_at) = ? AND MONTH(created_at) = ?";
        $params = [$year, $month];
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $sum = $stmt->fetchColumn();
    
    json_response(['success'=>true,'data'=>['sum'=>$sum,'filter'=>$filter,'year'=>$year,'month'=>$month,'date'=>$date]]);
}

// Profit summary with flexible filters
if($type === 'profit_summary'){
    if(!is_admin()){
        json_response(['success'=>false,'message'=>'Acceso denegado']);
    }

    // Profit basis setting: 'net' (excl. VAT) or 'gross' (incl. VAT). Default to 'gross' to match user expectation.
    $stmt = $pdo->prepare('SELECT value FROM settings WHERE `key` = ? LIMIT 1');
    $stmt->execute(['profit_basis']);
    $profitBasis = strtolower(trim((string) $stmt->fetchColumn()));
    if($profitBasis !== 'net' && $profitBasis !== 'gross') { $profitBasis = 'gross'; }

    // Get tax percent to net out VAT from sales price (only needed for net basis)
    $stmt = $pdo->prepare('SELECT value FROM settings WHERE `key` = ? LIMIT 1');
    $stmt->execute(['tax_percent']);
    $taxPercent = (float) $stmt->fetchColumn();
    if($taxPercent <= 0) $taxPercent = 15; // default
    $taxRate = $taxPercent / 100.0;

    $filter = $_GET['filter'] ?? 'day'; // default to day for precision
    $year = !empty($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
    $month = !empty($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
    $date = !empty($_GET['date']) ? $_GET['date'] : date('Y-m-d');

    // Build where clause on sales.created_at
    $where = '';
    $params = [];
    if($filter === 'current'){
        $where = 'WHERE MONTH(s.created_at) = MONTH(CURDATE()) AND YEAR(s.created_at) = YEAR(CURDATE())';
    } elseif($filter === 'day'){
        $where = 'WHERE DATE(s.created_at) = :date';
        $params[':date'] = $date;
    } elseif($filter === 'year'){
        $where = 'WHERE YEAR(s.created_at) = :year';
        $params[':year'] = $year;
    } elseif($filter === 'month'){
        $where = 'WHERE YEAR(s.created_at) = :year AND MONTH(s.created_at) = :month';
        $params[':year'] = $year; 
        $params[':month'] = $month;
    } else {
        $where = 'WHERE DATE(s.created_at) = :date';
        $params[':date'] = $date;
    }

    // Detect if sale_items has unit_cost column to use historical cost
    $hasUnitCost = false;
    try{
        $chk = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'unit_cost'");
        $chk->execute();
        $hasUnitCost = (bool)$chk->fetchColumn();
    } catch(Exception $ie){ $hasUnitCost = false; }
    $costExpr = $hasUnitCost ? 'COALESCE(si.unit_cost, p.cost)' : 'p.cost';

    if($profitBasis === 'net'){
        // Profit = sum( (net_unit_price - product_cost) * qty )
        // net_unit_price = si.unit_price / (1 + taxRate)
        $sql = "SELECT 
                    COALESCE(SUM( ((si.unit_price / (1 + :taxRate1)) - $costExpr) * si.quantity ), 0) AS profit,
                    COALESCE(SUM( (si.unit_price / (1 + :taxRate2)) * si.quantity ), 0) AS revenue_net,
                    COALESCE(SUM( $costExpr * si.quantity ), 0) AS cost
                FROM sales s
                JOIN sale_items si ON si.sale_id = s.id
                JOIN products p ON p.id = si.product_id
                $where";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':taxRate1', $taxRate);
        $stmt->bindValue(':taxRate2', $taxRate);
    } else {
        // Gross basis: compare values including VAT as stored in unit_price and cost
        $sql = "SELECT 
                    COALESCE(SUM( ((si.unit_price) - $costExpr) * si.quantity ), 0) AS profit,
                    COALESCE(SUM( (si.unit_price) * si.quantity ), 0) AS revenue_net,
                    COALESCE(SUM( $costExpr * si.quantity ), 0) AS cost
                FROM sales s
                JOIN sale_items si ON si.sale_id = s.id
                JOIN products p ON p.id = si.product_id
                $where";
        $stmt = $pdo->prepare($sql);
    }

    // bind where named params
    foreach($params as $k => $v){
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $row = $stmt->fetch();

    json_response(['success'=>true,'data'=>[
        'profit' => (float)$row['profit'],
        'revenue_net' => (float)$row['revenue_net'],
        'cost' => (float)$row['cost'],
        'tax_percent' => $taxPercent,
        'basis' => $profitBasis,
        'filter' => $filter,
        'year' => $year,
        'month' => $month,
        'date' => $date
    ]]);
}

// Endpoint para obtener total de egresos
if($type === 'expenses_summary'){
    if(!is_admin()){
        json_response(['success'=>false,'message'=>'Acceso denegado']);
    }
    
    $filter = $_GET['filter'] ?? 'day';
    $year = !empty($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
    $month = !empty($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
    $date = !empty($_GET['date']) ? $_GET['date'] : date('Y-m-d');
    
    // Build where clause on expenses.date
    $where = '';
    $params = [];
    if($filter === 'current'){
        $where = 'WHERE MONTH(e.date) = MONTH(CURDATE()) AND YEAR(e.date) = YEAR(CURDATE())';
    } elseif($filter === 'day'){
        $where = 'WHERE e.date = :date';
        $params[':date'] = $date;
    } elseif($filter === 'year'){
        $where = 'WHERE YEAR(e.date) = :year';
        $params[':year'] = $year;
    } elseif($filter === 'month'){
        $where = 'WHERE YEAR(e.date) = :year AND MONTH(e.date) = :month';
        $params[':year'] = $year; 
        $params[':month'] = $month;
    } else {
        $where = 'WHERE e.date = :date';
        $params[':date'] = $date;
    }
    
    $sql = "SELECT COALESCE(SUM(e.amount), 0) AS total_expenses FROM expenses e $where";
    $stmt = $pdo->prepare($sql);
    foreach($params as $k => $v){
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $row = $stmt->fetch();
    
    json_response(['success'=>true,'data'=>[
        'total_expenses' => (float)$row['total_expenses'],
        'filter' => $filter,
        'year' => $year,
        'month' => $month,
        'date' => $date
    ]]);
}

json_response(['success'=>false,'message'=>'Tipo no soportado']);
