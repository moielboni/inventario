<?php
// src/helpers.php - utilidades comunes
// secure session start with sensible defaults
if (session_status() === PHP_SESSION_NONE) {
    $cfg = (file_exists(__DIR__ . '/../config.php')) ? require __DIR__ . '/../config.php' : [];
    $name = $cfg['session_name'] ?? 'inv_sess';
    session_name($name);
    // cookie params
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $cookieParams = [
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',  // dejamos el dominio vacío para que use el actual
        'secure' => false, // cambiamos a false para desarrollo local
        'httponly' => true,
        'samesite' => 'Lax'
    ];
    if (PHP_VERSION_ID < 70300) {
        session_set_cookie_params($cookieParams['lifetime'], $cookieParams['path'] . '; samesite=' . $cookieParams['samesite'], $cookieParams['domain'], $cookieParams['secure'], $cookieParams['httponly']);
    } else {
        session_set_cookie_params($cookieParams);
    }
    session_start();

    // Security headers
    header("X-Frame-Options: SAMEORIGIN");
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: no-referrer-when-downgrade");
    header("Permissions-Policy: geolocation=()", false);
    header("Content-Security-Policy: default-src 'self' 'unsafe-inline' https: data:;");
}

function ensure_auth(){
    if(empty($_SESSION['user_id'])){
        $config = require __DIR__ . '/../config.php';
        header('Location: ' . dirname($config['base_url']) . '/public/login.php');
        exit;
    }
}

function csrf_token(){
    if(empty($_SESSION['csrf_token'])){
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf($token){
    if(empty($token) || empty($_SESSION['csrf_token'])) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

function json_response($data){
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function h($v){ return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// role helpers
function is_admin(){
    return !empty($_SESSION['role_name']) && $_SESSION['role_name'] === 'admin';
}

function is_seller(){
    return !empty($_SESSION['role_name']) && $_SESSION['role_name'] === 'seller';
}

function check_permission($module, $action = 'view') {
    // Matriz de permisos por rol
    $permissions = [
        'seller' => [
            'sales_pos' => ['view', 'create'],
            'products' => ['view'],  // solo lectura
            'expenses' => ['view','create'], // puede ver y crear (limitado a 1/día)
            'clients' => ['view', 'create', 'edit'], // acceso a clientes sin eliminar
            // Sin acceso a reportes ni a edición de productos
        ],
        'admin' => ['*' => ['*']]   // acceso total a todos los módulos y acciones
    ];

    $role = $_SESSION['role_name'] ?? '';
    
    // Admin tiene acceso total
    if($role === 'admin') return true;
    
    // Verificar permisos específicos
    if(!empty($permissions[$role][$module])) {
        return in_array($action, $permissions[$role][$module]) || in_array('*', $permissions[$role][$module]);
    }
    
    return false;
}

function require_permission($module, $action = 'view') {
    if(!check_permission($module, $action)) {
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            json_response(['success' => false, 'message' => 'Acceso denegado']);
        } else {
            http_response_code(403);
            include __DIR__ . '/../public/403.php';
            exit;
        }
    }
}

function require_admin(){
    if(!is_admin()){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            json_response(['success' => false, 'message' => 'Acceso denegado']);
        } else {
            http_response_code(403);
            include __DIR__ . '/../public/403.php';
            exit;
        }
    }
}

// Settings helpers with simple in-memory cache per request
function app_settings_get_all(){
    static $cache = null;
    if($cache !== null) return $cache;
    // ensure DB available
    if(!isset($GLOBALS['pdo'])){
        require_once __DIR__ . '/db.php';
    }
    $cache = [];
    try{
        $stmt = $GLOBALS['pdo']->query('SELECT `key`,`value` FROM settings');
        while($row = $stmt->fetch()){
            $cache[$row['key']] = $row['value'];
        }
    } catch (Throwable $e){
        // swallow errors and keep empty cache
    }
    return $cache;
}

function setting($key, $default = null){
    $all = app_settings_get_all();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

function currency_symbol(){
    return setting('currency_symbol', '$');
}

function currency_position(){
    // left or right
    $pos = strtolower((string)setting('currency_position', 'left'));
    return ($pos === 'right') ? 'right' : 'left';
}

function money($amount, $precision = 2){
    $num = number_format((float)$amount, $precision);
    $sym = currency_symbol();
    return currency_position() === 'right' ? ($num . ' ' . $sym) : ($sym . $num);
}

/**
 * Genera el tag HTML del favicon usando el logo de la empresa
 * @return string HTML del link rel="icon"
 */
function favicon_tag() {
    static $favicon = null;
    if ($favicon === null) {
        $logo = setting('company_logo', '');
        
        if ($logo && file_exists(__DIR__ . '/../public/uploads/' . $logo)) {
            $favicon = '<link rel="icon" type="image/x-icon" href="uploads/' . htmlspecialchars($logo) . '">';
        } else {
            // Favicon por defecto si no hay logo (emoji de tienda)
            $favicon = '<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🏪</text></svg>">';
        }
    }
    return $favicon;
}
