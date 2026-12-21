
-- ============================================================
-- EnnKha Database Update
-- Purpose: Add PRIMARY KEY and AUTO_INCREMENT to invoice_payments.id
-- ============================================================

ALTER TABLE `invoice_payments`
MODIFY COLUMN `id` INT(11) NOT NULL AUTO_INCREMENT,
ADD PRIMARY KEY (`id`);

-- ============================================================
-- End of database update
-- ============================================================
