-- Editable main pricing table heading. NULL / blank uses Pricing per person.
ALTER TABLE costing_packages ADD COLUMN quote_pricing_title VARCHAR(120) NULL DEFAULT NULL;
