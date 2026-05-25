-- Adds optional franchise-owned document branding fields.
-- Existing UI can keep using the current franchise profile fields; invoices
-- and quotations will use these values when they are populated.

ALTER TABLE franchises
  ADD COLUMN signed_seal VARCHAR(255) NULL AFTER co_logo,
  ADD COLUMN gstin VARCHAR(15) NULL AFTER co_logo,
  ADD COLUMN brand_color VARCHAR(7) NULL,
  ADD COLUMN tagline VARCHAR(180) NULL,
  ADD COLUMN authorized_signatory VARCHAR(100) NULL,
  ADD COLUMN signatory_designation VARCHAR(100) NULL,
  ADD COLUMN bank_name VARCHAR(100) NULL,
  ADD COLUMN upi_id VARCHAR(100) NULL,
  ADD COLUMN account_holder_name VARCHAR(100) NULL;
