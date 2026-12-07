-- Incremental reporting capture, compatible with MariaDB 10.5 and MySQL 8+.
-- Apply after the V2 report and refresh queue migrations. No DELIMITER directives are needed.
CREATE TABLE IF NOT EXISTS hggg_report_v2_changes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    source_table VARCHAR(32) NOT NULL,
    old_row LONGTEXT NULL,
    new_row LONGTEXT NULL,
    processed TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    KEY unprocessed_changes (processed, id),
    KEY journal_retention (processed, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hggg_report_v2_month_versions (
    report_month CHAR(7) NOT NULL,
    dirty_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    published_version BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (report_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hggg_report_v2_booking_months (
    booking_id BIGINT UNSIGNED NOT NULL,
    report_month CHAR(7) NOT NULL,
    kind VARCHAR(12) NOT NULL,
    PRIMARY KEY (booking_id, report_month, kind),
    KEY month_bookings (report_month, booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hggg_report_v2_booking_refs (
    entity_kind VARCHAR(16) NOT NULL,
    entity_key VARCHAR(255) NOT NULL,
    booking_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (entity_kind, entity_key, booking_id),
    KEY booking_refs (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hggg_report_v2_refresh_plans (
    job_id CHAR(32) NOT NULL,
    ready TINYINT(1) NOT NULL DEFAULT 0,
    force_rebuild TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hggg_report_v2_due_months (
    due_date DATE NOT NULL,
    report_month CHAR(7) NOT NULL,
    PRIMARY KEY (due_date, report_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hggg_report_v2_tracking_state (
    id TINYINT UNSIGNED NOT NULL,
    initialized TINYINT(1) NOT NULL DEFAULT 0,
    calculation_version CHAR(64) NULL,
    shared_metadata LONGTEXT NULL,
    metadata_dirty_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    metadata_published_version BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dependency lookups need a leading index, reusing existing indexes when present.
SET @hggg_v2_index_sql = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payment' AND COLUMN_NAME = 'BookingID' AND SEQ_IN_INDEX = 1) > 0,
    'SELECT 1', 'CREATE INDEX idx_hggg_v2_payment_bookingid ON `payment` (`BookingID`)');
PREPARE hggg_v2_index_stmt FROM @hggg_v2_index_sql;
EXECUTE hggg_v2_index_stmt;
DEALLOCATE PREPARE hggg_v2_index_stmt;

-- Dependency lookups need a leading index, reusing existing indexes when present.
SET @hggg_v2_index_sql = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_log' AND COLUMN_NAME = 'BookingID' AND SEQ_IN_INDEX = 1) > 0,
    'SELECT 1', 'CREATE INDEX idx_hggg_v2_booking_log_bookingid ON `booking_log` (`BookingID`)');
PREPARE hggg_v2_index_stmt FROM @hggg_v2_index_sql;
EXECUTE hggg_v2_index_stmt;
DEALLOCATE PREPARE hggg_v2_index_stmt;

-- Dependency lookups need a leading index, reusing existing indexes when present.
SET @hggg_v2_index_sql = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_product' AND COLUMN_NAME = 'BookingID' AND SEQ_IN_INDEX = 1) > 0,
    'SELECT 1', 'CREATE INDEX idx_hggg_v2_booking_product_bookingid ON `booking_product` (`BookingID`)');
PREPARE hggg_v2_index_stmt FROM @hggg_v2_index_sql;
EXECUTE hggg_v2_index_stmt;
DEALLOCATE PREPARE hggg_v2_index_stmt;

-- Dependency lookups need a leading index, reusing existing indexes when present.
SET @hggg_v2_index_sql = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product' AND COLUMN_NAME = 'ProductCode' AND SEQ_IN_INDEX = 1) > 0,
    'SELECT 1', 'CREATE INDEX idx_hggg_v2_product_productcode ON `product` (`ProductCode`)');
PREPARE hggg_v2_index_stmt FROM @hggg_v2_index_sql;
EXECUTE hggg_v2_index_stmt;
DEALLOCATE PREPARE hggg_v2_index_stmt;

-- Reapplying capture intentionally requires baseline validation again to cover any DDL gap.
INSERT INTO hggg_report_v2_tracking_state (id, initialized) VALUES (1, 0)
ON DUPLICATE KEY UPDATE initialized = 0;

DROP TRIGGER IF EXISTS `hggg_v2_booking_ai`;
CREATE TRIGGER `hggg_v2_booking_ai` AFTER INSERT ON `booking` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'booking', NULL, JSON_OBJECT('BookingID', NEW.`BookingID`, 'BookingNumber', NEW.`BookingNumber`, 'InsertDate', NEW.`InsertDate`, 'NetTotal', NEW.`NetTotal`, 'Status', NEW.`Status`, 'CancelStatus', NEW.`CancelStatus`, 'BookingConfirmationTitle', NEW.`BookingConfirmationTitle`, 'EndDate', NEW.`EndDate`, 'AfterSalesService', NEW.`AfterSalesService`, 'SalesAgent', NEW.`SalesAgent`, 'SalesAgent2', NEW.`SalesAgent2`, 'Destination', NEW.`Destination`, 'Source', NEW.`Source`, 'TeamID', NEW.`TeamID`), UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_booking_au`;
CREATE TRIGGER `hggg_v2_booking_au` AFTER UPDATE ON `booking` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'booking', JSON_OBJECT('BookingID', OLD.`BookingID`, 'BookingNumber', OLD.`BookingNumber`, 'InsertDate', OLD.`InsertDate`, 'NetTotal', OLD.`NetTotal`, 'Status', OLD.`Status`, 'CancelStatus', OLD.`CancelStatus`, 'BookingConfirmationTitle', OLD.`BookingConfirmationTitle`, 'EndDate', OLD.`EndDate`, 'AfterSalesService', OLD.`AfterSalesService`, 'SalesAgent', OLD.`SalesAgent`, 'SalesAgent2', OLD.`SalesAgent2`, 'Destination', OLD.`Destination`, 'Source', OLD.`Source`, 'TeamID', OLD.`TeamID`), JSON_OBJECT('BookingID', NEW.`BookingID`, 'BookingNumber', NEW.`BookingNumber`, 'InsertDate', NEW.`InsertDate`, 'NetTotal', NEW.`NetTotal`, 'Status', NEW.`Status`, 'CancelStatus', NEW.`CancelStatus`, 'BookingConfirmationTitle', NEW.`BookingConfirmationTitle`, 'EndDate', NEW.`EndDate`, 'AfterSalesService', NEW.`AfterSalesService`, 'SalesAgent', NEW.`SalesAgent`, 'SalesAgent2', NEW.`SalesAgent2`, 'Destination', NEW.`Destination`, 'Source', NEW.`Source`, 'TeamID', NEW.`TeamID`), UTC_TIMESTAMP(6) WHERE NOT (CAST(OLD.`BookingID` AS BINARY) <=> CAST(NEW.`BookingID` AS BINARY) AND CAST(OLD.`BookingNumber` AS BINARY) <=> CAST(NEW.`BookingNumber` AS BINARY) AND CAST(OLD.`InsertDate` AS BINARY) <=> CAST(NEW.`InsertDate` AS BINARY) AND CAST(OLD.`NetTotal` AS BINARY) <=> CAST(NEW.`NetTotal` AS BINARY) AND CAST(OLD.`Status` AS BINARY) <=> CAST(NEW.`Status` AS BINARY) AND CAST(OLD.`CancelStatus` AS BINARY) <=> CAST(NEW.`CancelStatus` AS BINARY) AND CAST(OLD.`BookingConfirmationTitle` AS BINARY) <=> CAST(NEW.`BookingConfirmationTitle` AS BINARY) AND CAST(OLD.`EndDate` AS BINARY) <=> CAST(NEW.`EndDate` AS BINARY) AND CAST(OLD.`AfterSalesService` AS BINARY) <=> CAST(NEW.`AfterSalesService` AS BINARY) AND CAST(OLD.`SalesAgent` AS BINARY) <=> CAST(NEW.`SalesAgent` AS BINARY) AND CAST(OLD.`SalesAgent2` AS BINARY) <=> CAST(NEW.`SalesAgent2` AS BINARY) AND CAST(OLD.`Destination` AS BINARY) <=> CAST(NEW.`Destination` AS BINARY) AND CAST(OLD.`Source` AS BINARY) <=> CAST(NEW.`Source` AS BINARY) AND CAST(OLD.`TeamID` AS BINARY) <=> CAST(NEW.`TeamID` AS BINARY));

DROP TRIGGER IF EXISTS `hggg_v2_booking_ad`;
CREATE TRIGGER `hggg_v2_booking_ad` AFTER DELETE ON `booking` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'booking', JSON_OBJECT('BookingID', OLD.`BookingID`, 'BookingNumber', OLD.`BookingNumber`, 'InsertDate', OLD.`InsertDate`, 'NetTotal', OLD.`NetTotal`, 'Status', OLD.`Status`, 'CancelStatus', OLD.`CancelStatus`, 'BookingConfirmationTitle', OLD.`BookingConfirmationTitle`, 'EndDate', OLD.`EndDate`, 'AfterSalesService', OLD.`AfterSalesService`, 'SalesAgent', OLD.`SalesAgent`, 'SalesAgent2', OLD.`SalesAgent2`, 'Destination', OLD.`Destination`, 'Source', OLD.`Source`, 'TeamID', OLD.`TeamID`), NULL, UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_booking_log_ai`;
CREATE TRIGGER `hggg_v2_booking_log_ai` AFTER INSERT ON `booking_log` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'booking_log', NULL, JSON_OBJECT('BookingID', NEW.`BookingID`, 'Column', NEW.`Column`, 'CurrentData', NEW.`CurrentData`, 'NewData', NEW.`NewData`, 'InsertDate', NEW.`InsertDate`), UTC_TIMESTAMP(6) WHERE (NEW.`Column` IN ('NetTotal','CancelStatus','BookingConfirmationTitle','Status'));

DROP TRIGGER IF EXISTS `hggg_v2_booking_log_au`;
CREATE TRIGGER `hggg_v2_booking_log_au` AFTER UPDATE ON `booking_log` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'booking_log', JSON_OBJECT('BookingID', OLD.`BookingID`, 'Column', OLD.`Column`, 'CurrentData', OLD.`CurrentData`, 'NewData', OLD.`NewData`, 'InsertDate', OLD.`InsertDate`), JSON_OBJECT('BookingID', NEW.`BookingID`, 'Column', NEW.`Column`, 'CurrentData', NEW.`CurrentData`, 'NewData', NEW.`NewData`, 'InsertDate', NEW.`InsertDate`), UTC_TIMESTAMP(6) WHERE NOT (CAST(OLD.`BookingID` AS BINARY) <=> CAST(NEW.`BookingID` AS BINARY) AND CAST(OLD.`Column` AS BINARY) <=> CAST(NEW.`Column` AS BINARY) AND CAST(OLD.`CurrentData` AS BINARY) <=> CAST(NEW.`CurrentData` AS BINARY) AND CAST(OLD.`NewData` AS BINARY) <=> CAST(NEW.`NewData` AS BINARY) AND CAST(OLD.`InsertDate` AS BINARY) <=> CAST(NEW.`InsertDate` AS BINARY)) AND (OLD.`Column` IN ('NetTotal','CancelStatus','BookingConfirmationTitle','Status') OR NEW.`Column` IN ('NetTotal','CancelStatus','BookingConfirmationTitle','Status'));

DROP TRIGGER IF EXISTS `hggg_v2_booking_log_ad`;
CREATE TRIGGER `hggg_v2_booking_log_ad` AFTER DELETE ON `booking_log` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'booking_log', JSON_OBJECT('BookingID', OLD.`BookingID`, 'Column', OLD.`Column`, 'CurrentData', OLD.`CurrentData`, 'NewData', OLD.`NewData`, 'InsertDate', OLD.`InsertDate`), NULL, UTC_TIMESTAMP(6) WHERE (OLD.`Column` IN ('NetTotal','CancelStatus','BookingConfirmationTitle','Status'));

DROP TRIGGER IF EXISTS `hggg_v2_payment_ai`;
CREATE TRIGGER `hggg_v2_payment_ai` AFTER INSERT ON `payment` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'payment', NULL, JSON_OBJECT('PaymentID', NEW.`PaymentID`, 'BookingID', NEW.`BookingID`, 'Date', NEW.`Date`, 'Type', NEW.`Type`, 'Credit', NEW.`Credit`, 'Debit', NEW.`Debit`, 'Status', NEW.`Status`), UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_payment_au`;
CREATE TRIGGER `hggg_v2_payment_au` AFTER UPDATE ON `payment` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'payment', JSON_OBJECT('PaymentID', OLD.`PaymentID`, 'BookingID', OLD.`BookingID`, 'Date', OLD.`Date`, 'Type', OLD.`Type`, 'Credit', OLD.`Credit`, 'Debit', OLD.`Debit`, 'Status', OLD.`Status`), JSON_OBJECT('PaymentID', NEW.`PaymentID`, 'BookingID', NEW.`BookingID`, 'Date', NEW.`Date`, 'Type', NEW.`Type`, 'Credit', NEW.`Credit`, 'Debit', NEW.`Debit`, 'Status', NEW.`Status`), UTC_TIMESTAMP(6) WHERE NOT (CAST(OLD.`PaymentID` AS BINARY) <=> CAST(NEW.`PaymentID` AS BINARY) AND CAST(OLD.`BookingID` AS BINARY) <=> CAST(NEW.`BookingID` AS BINARY) AND CAST(OLD.`Date` AS BINARY) <=> CAST(NEW.`Date` AS BINARY) AND CAST(OLD.`Type` AS BINARY) <=> CAST(NEW.`Type` AS BINARY) AND CAST(OLD.`Credit` AS BINARY) <=> CAST(NEW.`Credit` AS BINARY) AND CAST(OLD.`Debit` AS BINARY) <=> CAST(NEW.`Debit` AS BINARY) AND CAST(OLD.`Status` AS BINARY) <=> CAST(NEW.`Status` AS BINARY));

DROP TRIGGER IF EXISTS `hggg_v2_payment_ad`;
CREATE TRIGGER `hggg_v2_payment_ad` AFTER DELETE ON `payment` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'payment', JSON_OBJECT('PaymentID', OLD.`PaymentID`, 'BookingID', OLD.`BookingID`, 'Date', OLD.`Date`, 'Type', OLD.`Type`, 'Credit', OLD.`Credit`, 'Debit', OLD.`Debit`, 'Status', OLD.`Status`), NULL, UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_booking_product_ai`;
CREATE TRIGGER `hggg_v2_booking_product_ai` AFTER INSERT ON `booking_product` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'booking_product', NULL, JSON_OBJECT('BookingProductID', NEW.`BookingProductID`, 'BookingID', NEW.`BookingID`, 'ProductCode', NEW.`ProductCode`, 'Status', NEW.`Status`), UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_booking_product_au`;
CREATE TRIGGER `hggg_v2_booking_product_au` AFTER UPDATE ON `booking_product` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'booking_product', JSON_OBJECT('BookingProductID', OLD.`BookingProductID`, 'BookingID', OLD.`BookingID`, 'ProductCode', OLD.`ProductCode`, 'Status', OLD.`Status`), JSON_OBJECT('BookingProductID', NEW.`BookingProductID`, 'BookingID', NEW.`BookingID`, 'ProductCode', NEW.`ProductCode`, 'Status', NEW.`Status`), UTC_TIMESTAMP(6) WHERE NOT (CAST(OLD.`BookingProductID` AS BINARY) <=> CAST(NEW.`BookingProductID` AS BINARY) AND CAST(OLD.`BookingID` AS BINARY) <=> CAST(NEW.`BookingID` AS BINARY) AND CAST(OLD.`ProductCode` AS BINARY) <=> CAST(NEW.`ProductCode` AS BINARY) AND CAST(OLD.`Status` AS BINARY) <=> CAST(NEW.`Status` AS BINARY));

DROP TRIGGER IF EXISTS `hggg_v2_booking_product_ad`;
CREATE TRIGGER `hggg_v2_booking_product_ad` AFTER DELETE ON `booking_product` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'booking_product', JSON_OBJECT('BookingProductID', OLD.`BookingProductID`, 'BookingID', OLD.`BookingID`, 'ProductCode', OLD.`ProductCode`, 'Status', OLD.`Status`), NULL, UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_product_ai`;
CREATE TRIGGER `hggg_v2_product_ai` AFTER INSERT ON `product` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'product', NULL, JSON_OBJECT('ProductID', NEW.`ProductID`, 'ProductCode', NEW.`ProductCode`, 'Name', NEW.`Name`, 'CategoryID', NEW.`CategoryID`), UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_product_au`;
CREATE TRIGGER `hggg_v2_product_au` AFTER UPDATE ON `product` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'product', JSON_OBJECT('ProductID', OLD.`ProductID`, 'ProductCode', OLD.`ProductCode`, 'Name', OLD.`Name`, 'CategoryID', OLD.`CategoryID`), JSON_OBJECT('ProductID', NEW.`ProductID`, 'ProductCode', NEW.`ProductCode`, 'Name', NEW.`Name`, 'CategoryID', NEW.`CategoryID`), UTC_TIMESTAMP(6) WHERE NOT (CAST(OLD.`ProductID` AS BINARY) <=> CAST(NEW.`ProductID` AS BINARY) AND CAST(OLD.`ProductCode` AS BINARY) <=> CAST(NEW.`ProductCode` AS BINARY) AND CAST(OLD.`Name` AS BINARY) <=> CAST(NEW.`Name` AS BINARY) AND CAST(OLD.`CategoryID` AS BINARY) <=> CAST(NEW.`CategoryID` AS BINARY));

DROP TRIGGER IF EXISTS `hggg_v2_product_ad`;
CREATE TRIGGER `hggg_v2_product_ad` AFTER DELETE ON `product` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'product', JSON_OBJECT('ProductID', OLD.`ProductID`, 'ProductCode', OLD.`ProductCode`, 'Name', OLD.`Name`, 'CategoryID', OLD.`CategoryID`), NULL, UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_category_ai`;
CREATE TRIGGER `hggg_v2_category_ai` AFTER INSERT ON `category` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'category', NULL, JSON_OBJECT('CategoryID', NEW.`CategoryID`, 'Name', NEW.`Name`, 'State', NEW.`State`), UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_category_au`;
CREATE TRIGGER `hggg_v2_category_au` AFTER UPDATE ON `category` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'category', JSON_OBJECT('CategoryID', OLD.`CategoryID`, 'Name', OLD.`Name`, 'State', OLD.`State`), JSON_OBJECT('CategoryID', NEW.`CategoryID`, 'Name', NEW.`Name`, 'State', NEW.`State`), UTC_TIMESTAMP(6) WHERE NOT (CAST(OLD.`CategoryID` AS BINARY) <=> CAST(NEW.`CategoryID` AS BINARY) AND CAST(OLD.`Name` AS BINARY) <=> CAST(NEW.`Name` AS BINARY) AND CAST(OLD.`State` AS BINARY) <=> CAST(NEW.`State` AS BINARY));

DROP TRIGGER IF EXISTS `hggg_v2_category_ad`;
CREATE TRIGGER `hggg_v2_category_ad` AFTER DELETE ON `category` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'category', JSON_OBJECT('CategoryID', OLD.`CategoryID`, 'Name', OLD.`Name`, 'State', OLD.`State`), NULL, UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_source_ai`;
CREATE TRIGGER `hggg_v2_source_ai` AFTER INSERT ON `source` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'source', NULL, JSON_OBJECT('SourceID', NEW.`SourceID`, 'Name', NEW.`Name`), UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_source_au`;
CREATE TRIGGER `hggg_v2_source_au` AFTER UPDATE ON `source` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'source', JSON_OBJECT('SourceID', OLD.`SourceID`, 'Name', OLD.`Name`), JSON_OBJECT('SourceID', NEW.`SourceID`, 'Name', NEW.`Name`), UTC_TIMESTAMP(6) WHERE NOT (CAST(OLD.`SourceID` AS BINARY) <=> CAST(NEW.`SourceID` AS BINARY) AND CAST(OLD.`Name` AS BINARY) <=> CAST(NEW.`Name` AS BINARY));

DROP TRIGGER IF EXISTS `hggg_v2_source_ad`;
CREATE TRIGGER `hggg_v2_source_ad` AFTER DELETE ON `source` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'source', JSON_OBJECT('SourceID', OLD.`SourceID`, 'Name', OLD.`Name`), NULL, UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_admin_ai`;
CREATE TRIGGER `hggg_v2_admin_ai` AFTER INSERT ON `admin` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'admin', NULL, JSON_OBJECT('AdminID', NEW.`AdminID`, 'Name', NEW.`Name`), UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_admin_au`;
CREATE TRIGGER `hggg_v2_admin_au` AFTER UPDATE ON `admin` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'admin', JSON_OBJECT('AdminID', OLD.`AdminID`, 'Name', OLD.`Name`), JSON_OBJECT('AdminID', NEW.`AdminID`, 'Name', NEW.`Name`), UTC_TIMESTAMP(6) WHERE NOT (CAST(OLD.`AdminID` AS BINARY) <=> CAST(NEW.`AdminID` AS BINARY) AND CAST(OLD.`Name` AS BINARY) <=> CAST(NEW.`Name` AS BINARY));

DROP TRIGGER IF EXISTS `hggg_v2_admin_ad`;
CREATE TRIGGER `hggg_v2_admin_ad` AFTER DELETE ON `admin` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'admin', JSON_OBJECT('AdminID', OLD.`AdminID`, 'Name', OLD.`Name`), NULL, UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_team_ai`;
CREATE TRIGGER `hggg_v2_team_ai` AFTER INSERT ON `team` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'team', NULL, JSON_OBJECT('TeamID', NEW.`TeamID`, 'Name', NEW.`Name`), UTC_TIMESTAMP(6);

DROP TRIGGER IF EXISTS `hggg_v2_team_au`;
CREATE TRIGGER `hggg_v2_team_au` AFTER UPDATE ON `team` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'team', JSON_OBJECT('TeamID', OLD.`TeamID`, 'Name', OLD.`Name`), JSON_OBJECT('TeamID', NEW.`TeamID`, 'Name', NEW.`Name`), UTC_TIMESTAMP(6) WHERE NOT (CAST(OLD.`TeamID` AS BINARY) <=> CAST(NEW.`TeamID` AS BINARY) AND CAST(OLD.`Name` AS BINARY) <=> CAST(NEW.`Name` AS BINARY));

DROP TRIGGER IF EXISTS `hggg_v2_team_ad`;
CREATE TRIGGER `hggg_v2_team_ad` AFTER DELETE ON `team` FOR EACH ROW
INSERT INTO hggg_report_v2_changes (source_table, old_row, new_row, created_at)
SELECT 'team', JSON_OBJECT('TeamID', OLD.`TeamID`, 'Name', OLD.`Name`), NULL, UTC_TIMESTAMP(6);
