<?php
// public/logout.php
// use helpers to ensure same session config
require_once __DIR__ . '/../src/helpers.php';
// destroy session safely
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();
$config = require __DIR__ . '/../config.php';
header('Location: ' . $config['base_url'] . '/login.php');
exit;
