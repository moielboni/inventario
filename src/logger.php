<?php
// src/logger.php - registro de actividad
class Logger {
    private $pdo;
    private $user_id;

    public function __construct($pdo, $user_id = null){
        $this->pdo = $pdo;
        $this->user_id = $user_id;
    }

    public function log($action, $details = null, $level = 'info'){
        // crear tabla si no existe
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED,
            action VARCHAR(100) NOT NULL,
            details TEXT,
            ip VARCHAR(45),
            level ENUM('info','warning','error') DEFAULT 'info',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(user_id),
            INDEX(action),
            INDEX(level),
            INDEX(created_at)
        )");

        $stmt = $this->pdo->prepare('INSERT INTO activity_logs (user_id,action,details,ip,level) VALUES (?,?,?,?,?)');
        return $stmt->execute([
            $this->user_id,
            $action,
            $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $level
        ]);
    }

    public function error($action, $details = null){
        return $this->log($action, $details, 'error');
    }

    public function warning($action, $details = null){
        return $this->log($action, $details, 'warning');
    }
}