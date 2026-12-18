-- ============================================================
--  EnnKha Franchise Management Platform
--  Database: ennkha_db
--  Engine:   MySQL 8.x | Charset: utf8mb4
--  Run this entire file in phpMyAdmin > SQL tab
-- ============================================================

-- ------------------------------------------------------------
-- 1. FRANCHISES
-- ------------------------------------------------------------
CREATE TABLE franchises (
  id               INT           NOT NULL AUTO_INCREMENT,
  franchise_no     VARCHAR(3)    NOT NULL,
  co_name          VARCHAR(100)  NOT NULL,
  co_logo          VARCHAR(255)      NULL,
  signed_seal      VARCHAR(255)      NULL,
  gstin            VARCHAR(15)       NULL,
  email_preferred  VARCHAR(100)      NULL,
  address          TEXT              NULL,
  district_code    VARCHAR(3)    NOT NULL,
  alpha_code       VARCHAR(3)    NOT NULL,
  `year_month`     VARCHAR(4)    NOT NULL COMMENT 'MMYY format e.g. 0326',
  franchise_code   VARCHAR(20)   NOT NULL UNIQUE COMMENT 'Auto-generated e.g. 001614RKA0326',
  bank_account_no  VARCHAR(20)       NULL,
  account_holder_name VARCHAR(100)    NULL,
  bank_name        VARCHAR(100)      NULL,
  account_type     VARCHAR(20)       NULL,
  ifsc             VARCHAR(15)       NULL,
  branch           VARCHAR(100)      NULL,
  mobile_for_pay   VARCHAR(15)       NULL,
  upi_id           VARCHAR(100)      NULL,
  qr_code          VARCHAR(255)      NULL,
  brand_color      VARCHAR(7)        NULL,
  tagline          VARCHAR(180)      NULL,
  authorized_signatory VARCHAR(100)  NULL,
  signatory_designation VARCHAR(100) NULL,
  status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. FRANCHISE USERS  (Super Admin, Franchise Admin, Staff)
-- ------------------------------------------------------------
CREATE TABLE franchise_users (
  id            INT          NOT NULL AUTO_INCREMENT,
  franchise_id  INT          NOT NULL,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL COMMENT 'bcrypt cost 12',
  role          ENUM('super_admin','franchise_admin','staff') NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (franchise_id) REFERENCES franchises(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. CLIENTS
-- ------------------------------------------------------------
CREATE TABLE clients (
  id             INT          NOT NULL AUTO_INCREMENT,
  franchise_id   INT          NOT NULL,
  client_ref_no  VARCHAR(20)  NOT NULL UNIQUE COMMENT 'Auto-generated e.g. S001RKA001',
  enrol_no       VARCHAR(3)       NULL,
  first_letter   CHAR(1)          NULL,
  type_of_org    ENUM('Individual','HUF','Firm','BOI','AOP','Trust','Society','LLP','Company') NULL,
  name           VARCHAR(150) NOT NULL,
  date_of_incorporation DATE      NULL COMMENT 'Date of Incorporation / Registration',
  pan            VARCHAR(10)      NULL COMMENT 'Format AAAAA9999A',
  aadhaar        VARCHAR(12)      NULL,
  tan            VARCHAR(10)      NULL COMMENT 'Format AAAA99999A',
  gst            VARCHAR(15)      NULL COMMENT 'Primary GSTIN; full list in client_gstins',
  address_line1  VARCHAR(150)     NULL,
  address_line2  VARCHAR(150)     NULL,
  address_line3  VARCHAR(150)     NULL,
  district       VARCHAR(100)     NULL,
  state          VARCHAR(100)     NULL,
  country        VARCHAR(100)     NULL DEFAULT 'India',
  pin_code       VARCHAR(10)      NULL,
  mobile         VARCHAR(15)      NULL,
  email          VARCHAR(100)     NULL,
  it_password    VARCHAR(255)     NULL COMMENT 'AES-256-CBC encrypted',
  reference_note TEXT             NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (franchise_id) REFERENCES franchises(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3b. CLIENT GSTINS  (a company may hold one GSTIN per state)
--     clients.gst mirrors the primary GSTIN for legacy reads.
-- ------------------------------------------------------------
CREATE TABLE client_gstins (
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
  FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. SERVICES CATALOG
-- ------------------------------------------------------------
CREATE TABLE services_catalog (
  id            INT           NOT NULL AUTO_INCREMENT,
  category      VARCHAR(100)  NOT NULL,
  service_name  VARCHAR(150)  NOT NULL,
  default_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. QUOTATIONS
-- ------------------------------------------------------------
CREATE TABLE quotations (
  id             INT           NOT NULL AUTO_INCREMENT,
  franchise_id   INT           NOT NULL,
  client_id      INT               NULL COMMENT 'NULL while the client is still a draft',
  draft_client   JSON              NULL COMMENT 'Unsaved client - promoted to clients on acceptance',
  quotation_no   VARCHAR(30)   NOT NULL UNIQUE COMMENT 'e.g. QT-RKA-2026-0042',
  financial_year VARCHAR(9)        NULL COMMENT 'e.g. 2025-26',
  service_type   VARCHAR(100)      NULL,
  description    TEXT              NULL,
  terms_conditions TEXT             NULL,
  service_items  JSON              NULL,
  amount         DECIMAL(10,2)     NULL,
  tax_percent    DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  tax_amount     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_amount   DECIMAL(10,2)     NULL,
  status         ENUM('draft','sent','accepted','rejected','converted') NOT NULL DEFAULT 'draft',
  valid_until    DATE              NULL,
  created_by     INT               NULL,
  created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (franchise_id) REFERENCES franchises(id)      ON DELETE RESTRICT,
  FOREIGN KEY (client_id)    REFERENCES clients(id)          ON DELETE RESTRICT,
  FOREIGN KEY (created_by)   REFERENCES franchise_users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. INVOICES
-- ------------------------------------------------------------
CREATE TABLE invoices (
  id             INT           NOT NULL AUTO_INCREMENT,
  franchise_id   INT           NOT NULL,
  client_id      INT           NOT NULL,
  quotation_id   INT               NULL,
  invoice_no     VARCHAR(30)   NOT NULL UNIQUE COMMENT 'e.g. INV-RKA-2026-0087',
  financial_year VARCHAR(9)        NULL COMMENT 'e.g. 2025-26',
  service_type   VARCHAR(100)      NULL,
  description    TEXT              NULL,
  terms_conditions TEXT             NULL,
  service_items  JSON              NULL,
  amount         DECIMAL(10,2)     NULL,
  tax_percent    DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  tax_amount     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_amount   DECIMAL(10,2)     NULL,
  amount_received DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of invoice_payments',
  payment_status ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  payment_method VARCHAR(50)       NULL,
  paid_at        TIMESTAMP         NULL,
  due_date       DATE              NULL,
  created_by     INT               NULL,
  created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (franchise_id) REFERENCES franchises(id)      ON DELETE RESTRICT,
  FOREIGN KEY (client_id)    REFERENCES clients(id)          ON DELETE RESTRICT,
  FOREIGN KEY (quotation_id) REFERENCES quotations(id)       ON DELETE SET NULL,
  FOREIGN KEY (created_by)   REFERENCES franchise_users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6b. INVOICE PAYMENTS  (payment / receipt history)
--     invoices.amount_received is the running sum of these rows.
-- ------------------------------------------------------------
CREATE TABLE invoice_payments (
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
  FOREIGN KEY (invoice_id)   REFERENCES invoices(id)        ON DELETE CASCADE,
  FOREIGN KEY (franchise_id) REFERENCES franchises(id)      ON DELETE RESTRICT,
  FOREIGN KEY (created_by)   REFERENCES franchise_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. LOGIN ATTEMPTS  (rate-limiting brute force)
-- ------------------------------------------------------------
CREATE TABLE login_attempts (
  id         INT          NOT NULL AUTO_INCREMENT,
  email      VARCHAR(100) NOT NULL,
  ip_address VARCHAR(45)  NOT NULL,
  attempted_at TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_email_time (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  SEED DATA
-- ============================================================

-- ------------------------------------------------------------
-- Franchises (6 existing branches)
-- ------------------------------------------------------------
INSERT INTO franchises
  (id, franchise_no, co_name, email_preferred, district_code, alpha_code, `year_month`, franchise_code, status)
VALUES
  (1, '000', 'EnnKha No.1 Audit Firm',         'mmts2026@ennkha.com',       '614', 'MNK', '0326', '000614MNK0326', 'active'),
  (2, '001', 'RK Audit Firm',                  'rajkaudi95@ennkha.com',     '614', 'RKA', '0326', '001614RKA0326', 'active'),
  (3, '002', 'RD Audit & Co',                  'rdaud2397@ennkha.com',      '614', 'RDA', '0326', '002614RDA0326', 'active'),
  (4, '003', 'NS Consultancy',                 'nsshalini98@ennkha.com',    '614', 'NSC', '0326', '003614NSC0326', 'active'),
  (5, '004', 'Thiruppathi & Co Consulting',    'tcconsulting@ennkha.com',   '614', 'TCC', '0326', '004614TCC0326', 'active'),
  (6, '005', 'Radhaswamy & Associates',        'rsassociates26@ennkha.com', '617', 'RSA', '0326', '005617RSA0326', 'active');
-- ------------------------------------------------------------
-- Super Admin account
-- Password: Change@123
-- IMPORTANT: Replace the hash below with one generated by:
--   php -r "echo password_hash('Admin@123', PASSWORD_BCRYPT, ['cost'=>12]);"
-- ------------------------------------------------------------
INSERT INTO franchise_users (franchise_id, name, email, password_hash, role)
VALUES (
  1,
  'Mangaiyarkarasi',
  'mmts2026@ennkha.com',
  '$2y$12$JO7AvXKYWUWIojJ.X67pTOBCCxri6lTGtbWK8yvA7Wj1392r.KL5O',
  'super_admin'
);

-- ------------------------------------------------------------
-- Services Catalog
-- ------------------------------------------------------------
INSERT INTO services_catalog (category, service_name, default_price) VALUES

-- Income Tax
('Income Tax', 'Income Tax E-Filing Returns',       500.00),
('Income Tax', 'Income Tax Notice Replies',         1000.00),
('Income Tax', 'Income Tax Advance Tax Challans',    500.00),
('Income Tax', 'Income Tax Capital Gains Works',    2000.00),

-- GST
('GST', 'GST Registration',                         1500.00),
('GST', 'GST Return Filings',                        750.00),
('GST', 'GST 9 & 9C Filings',                       3000.00),
('GST', 'GST Notice Replies',                        1000.00),
('GST', 'GST Refund for Exports',                    2000.00),
('GST', 'GST Refund for Inverted Duty Structure',    2000.00),

-- Book Keeping
('Book Keeping', 'Tally Books',                      1500.00),
('Book Keeping', 'Zoho Books',                       1500.00),

-- Certificates
('Certificates', 'MSME Udyam Certificate',           1000.00),
('Certificates', 'ISO Certificate',                  5000.00),
('Certificates', 'IEC Certificate',                  2000.00),
('Certificates', 'Turnover Certificate',              500.00),
('Certificates', 'Pollution Control Certificate',    1500.00),
('Certificates', 'VISA Certificate',                  800.00),
('Certificates', 'Trust Utilisation Certificate',    1000.00),
('Certificates', 'Networth Certificate',              500.00),
('Certificates', '15CA-CB / Form 145-146',           1500.00),

-- Registrations
('Registrations', 'PAN Application',                  200.00),
('Registrations', 'TAN Application',                  300.00),
('Registrations', 'LUT Application',                  500.00),
('Registrations', 'FSSAI License',                   3000.00),
('Registrations', 'LEI Registration',                1000.00),
('Registrations', 'PF & ESI Registration',           2000.00),
('Registrations', 'Labour Act Registration',         1500.00),
('Registrations', 'Shop Establishment Act Registration', 1000.00),
('Registrations', 'Drugs Licence Application',       3000.00),
('Registrations', 'Trade Mark Application',          5000.00),
('Registrations', 'Firm/Association Registration',   2000.00),
('Registrations', 'Society/Trust Registration',      3000.00),
('Registrations', 'DARPAN Registration',             1500.00),
('Registrations', 'Professional Tax Registration',   1000.00),

-- Support Services
('Support', 'Provisional / Projected Statements',    2000.00),
('Support', 'TDS and TCS Returns',                    750.00),
('Support', 'Digital Signature Certificate',         1500.00),
('Support', 'ROC Filing',                            2000.00),
('Support', 'FCRA Registration',                     5000.00),
('Support', 'Form 26QB / Form 141',                   500.00),

-- Reports & Audits
('Audit', 'Project Report',                          3000.00),
('Audit', 'CMA Report',                              3000.00),
('Audit', 'Income Tax Audit',                        5000.00),
('Audit', 'Companies Act Audit',                     8000.00),
('Audit', 'Stock Audit',                             4000.00),
('Audit', 'Internal Audit',                          5000.00),

-- Deeds & Documents
('Deeds', 'HUF Deed',                                1500.00),
('Deeds', 'Partnership Deed',                        2000.00),
('Deeds', 'LLP Deed',                                3000.00),
('Deeds', 'Trust Deed',                              2500.00);

-- ============================================================
--  END OF FILE
-- ============================================================
