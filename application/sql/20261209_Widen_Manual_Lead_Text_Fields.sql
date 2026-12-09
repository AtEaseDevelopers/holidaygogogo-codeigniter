-- Allow longer Notes and Lead Intro values while preserving existing content.
ALTER TABLE `ghl_contacts`
  MODIFY COLUMN `notes` LONGTEXT NULL,
  MODIFY COLUMN `lead_intro` LONGTEXT NULL;
