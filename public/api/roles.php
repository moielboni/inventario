<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth();

$stmt = $pdo->query('SELECT id, name FROM roles ORDER BY id');
json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
