-- ============================================================
-- EnnKha Database Updates
-- Purpose: Update clients and quotations table structures
-- ============================================================


-- 1. CLIENTS TABLE
-- Rename date_of_incorporation to date_of_birth.
-- This changes the field label/meaning from incorporation date
-- to the client's date of birth.

ALTER TABLE `clients`
CHANGE COLUMN `date_of_incorporation`
`date_of_birth` DATE DEFAULT NULL;


-- 2. QUOTATIONS TABLE
-- Add PRIMARY KEY to the id column.
-- Enable AUTO_INCREMENT so every new quotation gets a unique ID.

ALTER TABLE `quotations`
MODIFY COLUMN `id` INT(11) NOT NULL AUTO_INCREMENT,
ADD PRIMARY KEY (`id`);


-- ============================================================
-- End of database updates
-- ============================================================