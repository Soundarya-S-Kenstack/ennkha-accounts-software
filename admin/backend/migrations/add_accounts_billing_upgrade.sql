-- ============================================================
--  Accounts & Billing System Upgrade
--  - Date of Birth  -> Date of Incorporation/Registration
--  - Multiple GSTINs per client (normalized)
--  - Financial Year on quotations
--  - Draft (unsaved) clients on quotations
--  - Invoice partial payment history
--  Safe to re-run: every statement is guarded.
-- ============================================================

SET @db_name = DATABASE();

-- ------------------------------------------------------------
-- 1. CLIENTS: rename date_of_birth -> date_of_incorporation
-- ------------------------------------------------------------
SET @sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'clients'
            AND COLUMN_NAME = 'date_of_incorporation'),
  'SELECT 1',
  IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'clients'
              AND COLUMN_NAME = 'date_of_birth'),
    'ALTER TABLE clients CHANGE COLUMN date_of_birth date_of_incorporation DATE NULL COMMENT ''Date of Incorporation / Registration''',
    'ALTER TABLE clients ADD COLUMN date_of_incorporation DATE NULL COMMENT ''Date of Incorporation / Registration'' AFTER name'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- 2. CLIENT GSTINS (multiple GST numbers per client)
--    clients.gst is retained and mirrors the primary GSTIN so
--    existing PDF / search / report queries keep working.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS client_gstins (
  id          INT         NOT NULL AUTO_INCREMENT,
  client_id   INT         NOT NULL,
  gstin       VARCHAR(15) NOT NULL,
  state_code  VARCHAR(2)      NULL COMMENT 'First 2 chars of GSTIN',
  trade_name  VARCHAR(150)    NULL COMMENT 'Optional label e.g. branch name',
  is_primary  TINYINT(1)  NOT NULL DEFAULT 0,
  created_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_client_gstin (client_id, gstin),
  INDEX idx_gstin (gstin),
  CONSTRAINT fk_client_gstins_client
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill existing single GST values as the primary GSTIN
INSERT IGNORE INTO client_gstins (client_id, gstin, state_code, is_primary)
SELECT id, UPPER(gst), LEFT(UPPER(gst), 2), 1
FROM clients
WHERE gst IS NOT NULL AND TRIM(gst) <> '';

-- ------------------------------------------------------------
-- 3. QUOTATIONS: financial year + draft (unsaved) client support
-- ------------------------------------------------------------
SET @sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'quotations' AND COLUMN_NAME = 'financial_year'),
  'SELECT 1',
  'ALTER TABLE quotations ADD COLUMN financial_year VARCHAR(9) NULL COMMENT ''e.g. 2025-26'' AFTER quotation_no'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- draft_client holds an unsaved client until the quotation is accepted
SET @sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'quotations' AND COLUMN_NAME = 'draft_client'),
  'SELECT 1',
  'ALTER TABLE quotations ADD COLUMN draft_client JSON NULL COMMENT ''Unsaved client - promoted to clients on acceptance'' AFTER client_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- client_id must become nullable so a quotation can hold only a draft client
SET @sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'quotations'
            AND COLUMN_NAME = 'client_id' AND IS_NULLABLE = 'YES'),
  'SELECT 1',
  'ALTER TABLE quotations MODIFY COLUMN client_id INT NULL'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill financial year for existing rows from created_at
UPDATE quotations
SET financial_year = IF(
  MONTH(created_at) >= 4,
  CONCAT(YEAR(created_at), '-', LPAD(MOD(YEAR(created_at) + 1, 100), 2, '0')),
  CONCAT(YEAR(created_at) - 1, '-', LPAD(MOD(YEAR(created_at), 100), 2, '0'))
)
WHERE financial_year IS NULL;

-- ------------------------------------------------------------
-- 4. INVOICES: financial year + amount received tracking
-- ------------------------------------------------------------
SET @sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'invoices' AND COLUMN_NAME = 'financial_year'),
  'SELECT 1',
  'ALTER TABLE invoices ADD COLUMN financial_year VARCHAR(9) NULL COMMENT ''e.g. 2025-26'' AFTER invoice_no'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'invoices' AND COLUMN_NAME = 'amount_received'),
  'SELECT 1',
  'ALTER TABLE invoices ADD COLUMN amount_received DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT ''Sum of invoice_payments'' AFTER total_amount'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE invoices
SET financial_year = IF(
  MONTH(created_at) >= 4,
  CONCAT(YEAR(created_at), '-', LPAD(MOD(YEAR(created_at) + 1, 100), 2, '0')),
  CONCAT(YEAR(created_at) - 1, '-', LPAD(MOD(YEAR(created_at), 100), 2, '0'))
)
WHERE financial_year IS NULL;

-- Existing fully-paid invoices already received their full total
UPDATE invoices
SET amount_received = total_amount
WHERE payment_status = 'paid' AND amount_received = 0.00;

-- ------------------------------------------------------------
-- 5. INVOICE PAYMENTS (payment / receipt history)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS invoice_payments (
  id             INT           NOT NULL AUTO_INCREMENT,
  invoice_id     INT           NOT NULL,
  franchise_id   INT           NOT NULL,
  amount         DECIMAL(10,2) NOT NULL,
  payment_method VARCHAR(50)       NULL,
  reference_no   VARCHAR(60)       NULL COMMENT 'UTR / cheque / txn reference',
  paid_on        DATE          NOT NULL,
  note           VARCHAR(255)      NULL,
  created_by     INT               NULL,
  created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_invoice   (invoice_id),
  INDEX idx_franchise (franchise_id),
  INDEX idx_paid_on   (paid_on),
  CONSTRAINT fk_invoice_payments_invoice
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
  CONSTRAINT fk_invoice_payments_franchise
    FOREIGN KEY (franchise_id) REFERENCES franchises(id) ON DELETE RESTRICT,
  CONSTRAINT fk_invoice_payments_user
    FOREIGN KEY (created_by) REFERENCES franchise_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed a history row for invoices already marked paid before this feature
INSERT INTO invoice_payments (invoice_id, franchise_id, amount, payment_method, paid_on, note, created_by)
SELECT i.id, i.franchise_id, i.total_amount, i.payment_method,
       COALESCE(DATE(i.paid_at), DATE(i.created_at)), 'Migrated from legacy full payment', i.created_by
FROM invoices i
WHERE i.payment_status = 'paid'
  AND NOT EXISTS (SELECT 1 FROM invoice_payments p WHERE p.invoice_id = i.id);

-- ------------------------------------------------------------
-- 6. Helpful indexes for reporting
-- ------------------------------------------------------------
SET @sql = IF(
  EXISTS (SELECT 1 FROM information_schema.STATISTICS
          WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'invoices' AND INDEX_NAME = 'idx_inv_report'),
  'SELECT 1',
  'CREATE INDEX idx_inv_report ON invoices (franchise_id, payment_status, created_at)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
  EXISTS (SELECT 1 FROM information_schema.STATISTICS
          WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'quotations' AND INDEX_NAME = 'idx_qt_report'),
  'SELECT 1',
  'CREATE INDEX idx_qt_report ON quotations (franchise_id, status, created_at)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
--  END OF MIGRATION
-- ============================================================
