-- ============================================================
--  EnnKha Franchise Management Platform
--  Database: ennkha_db
--  Engine:   MySQL 8.x / MariaDB 10.4+ | Charset: utf8mb4
--
--  Full current schema plus starter data, for a NEW, EMPTY database.
--  No client, quotation, invoice or payment records are included.
--  Never commit a production export here: it holds PAN, Aadhaar
--  and encrypted client passwords.
-- ============================================================

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- TABLES
-- ------------------------------------------------------------
CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `client_ref_no` varchar(20) NOT NULL COMMENT 'Auto-generated e.g. S001RKA001',
  `enrol_no` varchar(3) DEFAULT NULL,
  `first_letter` char(1) DEFAULT NULL,
  `type_of_org` enum('Individual','HUF','Firm','BOI','AOP','Trust','Society','LLP','Company') DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `date_of_incorporation` date DEFAULT NULL COMMENT 'Date of Incorporation / Registration',
  `pan` varchar(10) DEFAULT NULL,
  `aadhaar` varchar(12) DEFAULT NULL,
  `tan` varchar(10) DEFAULT NULL,
  `gst` varchar(15) DEFAULT NULL,
  `address_line1` varchar(150) DEFAULT NULL,
  `address_line2` varchar(150) DEFAULT NULL,
  `address_line3` varchar(150) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'India',
  `pin_code` varchar(10) DEFAULT NULL,
  `mobile` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `it_password` varchar(255) DEFAULT NULL COMMENT 'AES-256-CBC encrypted',
  `reference_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `client_gstins` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `gstin` varchar(15) NOT NULL,
  `state_code` varchar(2) DEFAULT NULL COMMENT 'First 2 chars of GSTIN',
  `trade_name` varchar(150) DEFAULT NULL COMMENT 'Optional label e.g. branch name',
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `district_codes` (
  `state_code` varchar(3) NOT NULL,
  `district` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `franchises` (
  `id` int(11) NOT NULL,
  `franchise_no` varchar(3) NOT NULL,
  `co_name` varchar(100) NOT NULL,
  `co_logo` varchar(255) DEFAULT NULL,
  `signed_seal` varchar(255) DEFAULT NULL,
  `gstin` varchar(15) DEFAULT NULL,
  `email_preferred` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district_code` varchar(3) NOT NULL,
  `alpha_code` varchar(3) NOT NULL,
  `year_month` varchar(4) NOT NULL COMMENT 'MMYY format e.g. 0326',
  `franchise_code` varchar(20) NOT NULL COMMENT 'Auto-generated e.g. 001614RKA0326',
  `bank_account_no` varchar(20) DEFAULT NULL,
  `account_holder_name` varchar(100) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `account_type` varchar(20) DEFAULT NULL,
  `ifsc` varchar(15) DEFAULT NULL,
  `branch` varchar(100) DEFAULT NULL,
  `mobile_for_pay` varchar(15) DEFAULT NULL,
  `upi_id` varchar(100) DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `brand_color` varchar(7) DEFAULT NULL,
  `tagline` varchar(180) DEFAULT NULL,
  `authorized_signatory` varchar(100) DEFAULT NULL,
  `signatory_designation` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `co_logo_blob` mediumblob DEFAULT NULL,
  `co_logo_mime` varchar(100) DEFAULT NULL,
  `signed_seal_blob` mediumblob DEFAULT NULL,
  `signed_seal_mime` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `franchise_users` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `avatar_url` varchar(500) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL COMMENT 'bcrypt cost 12',
  `role` enum('super_admin','franchise_admin','staff') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `quotation_id` int(11) DEFAULT NULL,
  `invoice_no` varchar(30) NOT NULL COMMENT 'e.g. INV-RKA-2026-0087',
  `financial_year` varchar(9) DEFAULT NULL COMMENT 'e.g. 2025-26',
  `service_type` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `terms_conditions` text DEFAULT NULL,
  `service_items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`service_items`)),
  `amount` decimal(10,2) DEFAULT NULL,
  `tax_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `amount_received` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of invoice_payments',
  `payment_status` enum('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  `payment_method` varchar(50) DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoice_payments` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `reference_no` varchar(60) DEFAULT NULL COMMENT 'UTR / cheque / txn reference',
  `paid_on` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `quotations` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `draft_client` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Unsaved client - promoted to clients on acceptance' CHECK (json_valid(`draft_client`)),
  `quotation_no` varchar(30) NOT NULL COMMENT 'e.g. QT-RKA-2026-0042',
  `financial_year` varchar(9) DEFAULT NULL COMMENT 'e.g. 2025-26',
  `service_type` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `terms_conditions` text DEFAULT NULL,
  `service_items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`service_items`)),
  `amount` decimal(10,2) DEFAULT NULL,
  `tax_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `status` enum('draft','sent','accepted','rejected','converted') NOT NULL DEFAULT 'draft',
  `valid_until` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `services_catalog` (
  `id` int(11) NOT NULL,
  `category` varchar(100) NOT NULL,
  `service_name` varchar(150) NOT NULL,
  `default_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- KEYS, AUTO_INCREMENT AND FOREIGN KEYS
-- ------------------------------------------------------------
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `client_ref_no` (`client_ref_no`),
  ADD KEY `franchise_id` (`franchise_id`);

ALTER TABLE `client_gstins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_client_gstin` (`client_id`,`gstin`),
  ADD KEY `idx_gstin` (`gstin`);

ALTER TABLE `district_codes`
  ADD PRIMARY KEY (`state_code`);

ALTER TABLE `franchises`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `franchise_code` (`franchise_code`);

ALTER TABLE `franchise_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `franchise_id` (`franchise_id`);

ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `quotation_id` (`quotation_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_inv_report` (`franchise_id`,`payment_status`,`created_at`);

ALTER TABLE `invoice_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_invoice` (`invoice_id`),
  ADD KEY `idx_franchise` (`franchise_id`),
  ADD KEY `idx_paid_on` (`paid_on`),
  ADD KEY `fk_invoice_payments_user` (`created_by`);

ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_time` (`email`,`attempted_at`);

ALTER TABLE `quotations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `quotation_no` (`quotation_no`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_qt_report` (`franchise_id`,`status`,`created_at`);

ALTER TABLE `services_catalog`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `client_gstins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `franchises`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `franchise_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `invoice_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `quotations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `services_catalog`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `clients`
  ADD CONSTRAINT `clients_ibfk_1` FOREIGN KEY (`franchise_id`) REFERENCES `franchises` (`id`);

ALTER TABLE `client_gstins`
  ADD CONSTRAINT `fk_client_gstins_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

ALTER TABLE `franchise_users`
  ADD CONSTRAINT `franchise_users_ibfk_1` FOREIGN KEY (`franchise_id`) REFERENCES `franchises` (`id`);

ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`franchise_id`) REFERENCES `franchises` (`id`),
  ADD CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
  ADD CONSTRAINT `invoices_ibfk_3` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `invoices_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `franchise_users` (`id`) ON DELETE SET NULL;

ALTER TABLE `invoice_payments`
  ADD CONSTRAINT `fk_invoice_payments_franchise` FOREIGN KEY (`franchise_id`) REFERENCES `franchises` (`id`),
  ADD CONSTRAINT `fk_invoice_payments_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_invoice_payments_user` FOREIGN KEY (`created_by`) REFERENCES `franchise_users` (`id`) ON DELETE SET NULL;

ALTER TABLE `quotations`
  ADD CONSTRAINT `quotations_ibfk_1` FOREIGN KEY (`franchise_id`) REFERENCES `franchises` (`id`),
  ADD CONSTRAINT `quotations_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
  ADD CONSTRAINT `quotations_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `franchise_users` (`id`) ON DELETE SET NULL;

-- ============================================================
--  SEED DATA
-- ============================================================

-- Franchises
INSERT INTO franchises
  (id, franchise_no, co_name, email_preferred, district_code, alpha_code, `year_month`, franchise_code, status)
VALUES
  (1, '000', 'EnnKha No.1 Audit Firm',         'mmts2026@ennkha.com',       '614', 'MNK', '0326', '000614MNK0326', 'active'),
  (2, '001', 'RK Audit Firm',                  'rajkaudi95@ennkha.com',     '614', 'RKA', '0326', '001614RKA0326', 'active'),
  (3, '002', 'RD Audit & Co',                  'rdaud2397@ennkha.com',      '614', 'RDA', '0326', '002614RDA0326', 'active'),
  (4, '003', 'NS Consultancy',                 'nsshalini98@ennkha.com',    '614', 'NSC', '0326', '003614NSC0326', 'active'),
  (5, '004', 'Thiruppathi & Co Consulting',    'tcconsulting@ennkha.com',   '614', 'TCC', '0326', '004614TCC0326', 'active'),
  (6, '005', 'Radhaswamy & Associates',        'rsassociates26@ennkha.com', '617', 'RSA', '0326', '005617RSA0326', 'active');

-- Super Admin account (local development only)
-- Password: Local@12345
-- Change it straight after the first login. To generate a new hash:
--   php -r "echo password_hash('NewPassword', PASSWORD_BCRYPT, ['cost'=>12]);"
INSERT INTO franchise_users (franchise_id, name, email, password_hash, role)
VALUES (
  1,
  'Mangaiyarkarasi',
  'mmts2026@ennkha.com',
  '$2y$12$q/kDwXTWJrjot/QeTqFBO.5x9QJ1R.3shoARsVNsTi.ZtGK6VS9nu',
  'super_admin'
);

-- Services catalog
INSERT INTO `services_catalog` (`id`, `category`, `service_name`, `default_price`, `is_active`) VALUES
(1, 'Income Tax', 'Income Tax E-Filing Returns', 500.00, 1),
(2, 'Income Tax', 'Income Tax Notice Replies', 1000.00, 1),
(3, 'Income Tax', 'Income Tax Advance Tax Challans', 500.00, 1),
(4, 'Income Tax', 'Income Tax Capital Gains Works', 2000.00, 1),
(5, 'GST', 'GST Registration', 1500.00, 1),
(6, 'GST', 'GST Return Filings', 750.00, 1),
(7, 'GST', 'GST 9 & 9C Filings', 3000.00, 1),
(8, 'GST', 'GST Notice Replies', 1000.00, 1),
(9, 'GST', 'GST Refund for Exports', 2000.00, 1),
(10, 'GST', 'GST Refund for Inverted Duty Structure', 2000.00, 1),
(11, 'Book Keeping', 'Tally Books', 1500.00, 1),
(12, 'Book Keeping', 'Zoho Books', 1500.00, 1),
(13, 'Certificates', 'MSME Udyam Certificate', 1000.00, 1),
(14, 'Certificates', 'ISO Certificate', 5000.00, 1),
(15, 'Certificates', 'IEC Certificate', 2000.00, 1),
(16, 'Certificates', 'Turnover Certificate', 500.00, 1),
(17, 'Certificates', 'Pollution Control Certificate', 1500.00, 1),
(18, 'Certificates', 'VISA Certificate', 800.00, 1),
(19, 'Certificates', 'Trust Utilisation Certificate', 1000.00, 1),
(20, 'Certificates', 'Networth Certificate', 500.00, 1),
(21, 'Certificates', '15CA-CB / Form 145-146', 1500.00, 1),
(22, 'Registrations', 'PAN Application', 200.00, 1),
(23, 'Registrations', 'TAN Application', 300.00, 1),
(24, 'Registrations', 'LUT Application', 500.00, 1),
(25, 'Registrations', 'FSSAI License', 3000.00, 1),
(26, 'Registrations', 'LEI Registration', 1000.00, 1),
(27, 'Registrations', 'PF & ESI Registration', 2000.00, 1),
(28, 'Registrations', 'Labour Act Registration', 1500.00, 1),
(29, 'Registrations', 'Shop Establishment Act Registration', 1000.00, 1),
(30, 'Registrations', 'Drugs Licence Application', 3000.00, 1),
(31, 'Registrations', 'Trade Mark Application', 5000.00, 1),
(32, 'Registrations', 'Firm/Association Registration', 2000.00, 1),
(33, 'Registrations', 'Society/Trust Registration', 3000.00, 1),
(34, 'Registrations', 'DARPAN Registration', 1500.00, 1),
(35, 'Registrations', 'Professional Tax Registration', 1000.00, 1),
(36, 'Support', 'Provisional / Projected Statements', 2000.00, 1),
(37, 'Support', 'TDS and TCS Returns', 750.00, 1),
(38, 'Support', 'Digital Signature Certificate', 1500.00, 1),
(39, 'Support', 'ROC Filing', 2000.00, 1),
(40, 'Support', 'FCRA Registration', 5000.00, 1),
(41, 'Support', 'Form 26QB / Form 141', 500.00, 1),
(42, 'Audit', 'Project Report', 3000.00, 1),
(43, 'Audit', 'CMA Report', 3000.00, 1),
(44, 'Audit', 'Income Tax Audit', 5000.00, 1),
(45, 'Audit', 'Companies Act Audit', 8000.00, 1),
(46, 'Audit', 'Stock Audit', 4000.00, 1),
(47, 'Audit', 'Internal Audit', 5000.00, 1),
(48, 'Deeds', 'HUF Deed', 1500.00, 1),
(49, 'Deeds', 'Partnership Deed', 2000.00, 1),
(50, 'Deeds', 'LLP Deed', 3000.00, 1),
(51, 'Deeds', 'Trust Deed', 2500.00, 1);

-- District codes
INSERT INTO `district_codes` (`state_code`, `district`, `created_at`, `updated_at`) VALUES
('602', 'Thiruvallur', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('603', 'Chennai', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('604', 'Kancheepuram', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('605', 'Vellore', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('606', 'Tiruvannamalai', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('607', 'Viluppuram', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('608', 'Salem', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('609', 'Namakkal', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('610', 'Erode', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('611', 'The Nilgiris', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('612', 'Dindigul', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('613', 'Karur', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('614', 'Tiruchirappalli', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('615', 'Perambalur', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('616', 'Ariyalur', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('617', 'Cuddalore', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('618', 'Nagapattinam', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('619', 'Thiruvarur', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('620', 'Thanjavur', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('621', 'Pudukkottai', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('622', 'Sivaganga', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('623', 'Madurai', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('624', 'Theni', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('625', 'Virudhunagar', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('626', 'Ramanathapuram', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('627', 'Thoothukkudi', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('628', 'Tirunelveli', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('629', 'Kanniyakumari', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('630', 'Dharmapuri', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('631', 'Krishnagiri', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('632', 'Coimbatore', '2026-05-26 12:03:24', '2026-05-26 12:03:24'),
('633', 'Tiruppur', '2026-05-26 12:03:24', '2026-05-26 12:03:24');
