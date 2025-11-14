-- Migration: add unit_cost to sale_items to record cost at time of sale
ALTER TABLE `sale_items`
  ADD COLUMN `unit_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `quantity`;
