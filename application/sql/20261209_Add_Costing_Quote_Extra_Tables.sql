-- Independent additional pricing tables for Hotel & Package and the quotation PDF.
ALTER TABLE costing_packages ADD COLUMN quote_extra_tables LONGTEXT NULL;
