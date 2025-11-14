-- Primero verificamos si ya existe la columna invoice_id en sales
SET @exist := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'sales'
    AND COLUMN_NAME = 'invoice_id'
);

SET @sqlstmt := IF(
    @exist = 0,
    'ALTER TABLE `sales` ADD COLUMN `invoice_id` int(11) DEFAULT NULL AFTER `total`',
    'SELECT "Column invoice_id already exists in sales table"'
);

PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Crear la tabla invoices si no existe
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(50) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Agregar las claves foráneas una por una para mejor control de errores
ALTER TABLE `invoices`
ADD KEY `sale_id` (`sale_id`),
ADD KEY `client_id` (`client_id`),
ADD KEY `user_id` (`user_id`);

-- Agregar las constraints si no existen
SET @exist := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'invoices'
    AND CONSTRAINT_NAME = 'fk_invoice_sale'
);

SET @sqlstmt := IF(
    @exist = 0,
    'ALTER TABLE `invoices` 
    ADD CONSTRAINT `fk_invoice_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
    ADD CONSTRAINT `fk_invoice_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
    ADD CONSTRAINT `fk_invoice_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)',
    'SELECT "Foreign key constraints already exist in invoices table"'
);

PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Agregar la referencia desde sales a invoices si no existe
SET @exist := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'sales'
    AND CONSTRAINT_NAME = 'fk_sales_invoice'
);

SET @sqlstmt := IF(
    @exist = 0,
    'ALTER TABLE `sales` 
    ADD CONSTRAINT `fk_sales_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`)',
    'SELECT "Foreign key constraint already exists in sales table"'
);

PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;