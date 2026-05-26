ALTER TABLE franchises
  ADD COLUMN co_logo_blob MEDIUMBLOB NULL,
  ADD COLUMN co_logo_mime VARCHAR(100) NULL,
  ADD COLUMN signed_seal_blob MEDIUMBLOB NULL,
  ADD COLUMN signed_seal_mime VARCHAR(100) NULL;
