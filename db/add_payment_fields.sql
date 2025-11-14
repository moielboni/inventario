-- Agregar campos para monto recibido y cambio en la tabla sales
USE `inventario`;

ALTER TABLE `sales` 
ADD COLUMN `amount_received` DECIMAL(12,2) NULL DEFAULT NULL COMMENT 'Monto recibido del cliente' AFTER `payment_method`,
ADD COLUMN `change_amount` DECIMAL(12,2) NULL DEFAULT NULL COMMENT 'Cambio devuelto al cliente' AFTER `amount_received`;
