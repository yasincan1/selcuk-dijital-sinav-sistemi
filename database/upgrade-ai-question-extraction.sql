-- Approved extraction belongs to the source document version.
ALTER TABLE question_documents
  ADD COLUMN extraction_json LONGTEXT NULL,
  ADD COLUMN extraction_model VARCHAR(128) NULL,
  ADD COLUMN extraction_approved_by BIGINT UNSIGNED NULL,
  ADD COLUMN extraction_approved_at DATETIME NULL;
