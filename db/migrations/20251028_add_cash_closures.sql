-- Migration: Crear tabla cash_closures para registro de cierres de caja
-- Date: 2025-10-28

CREATE TABLE IF NOT EXISTS cash_closures (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    closure_date DATE NOT NULL,
    
    -- Totales calculados del sistema
    sales_count INT DEFAULT 0,
    total_sales DECIMAL(12,2) DEFAULT 0.00,
    total_expenses DECIMAL(12,2) DEFAULT 0.00,
    expected_cash DECIMAL(12,2) DEFAULT 0.00,
    
    -- Monto real contado
    actual_cash DECIMAL(12,2) DEFAULT 0.00,
    difference DECIMAL(12,2) DEFAULT 0.00, -- positivo = sobrante, negativo = faltante
    
    -- Desglose por método de pago
    cash_sales DECIMAL(12,2) DEFAULT 0.00,
    card_sales DECIMAL(12,2) DEFAULT 0.00,
    transfer_sales DECIMAL(12,2) DEFAULT 0.00,
    
    -- Detalles adicionales
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_closure_date (closure_date),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
