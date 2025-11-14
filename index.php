<?php
// Redirigir a la página principal en public/
require_once __DIR__ . '/config.php';
header('Location: public/login.php');
exit;