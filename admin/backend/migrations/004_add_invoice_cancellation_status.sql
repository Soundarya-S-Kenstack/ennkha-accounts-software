ALTER TABLE invoices
ADD COLUMN invoice_status ENUM('active', 'cancelled')
NOT NULL DEFAULT 'active'
AFTER payment_status;