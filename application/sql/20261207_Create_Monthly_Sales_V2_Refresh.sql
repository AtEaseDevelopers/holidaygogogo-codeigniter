-- Apply after 20261205_Create_Monthly_Sales_Reports_V2.sql, to each company database.
-- A nullable unique slot allows history but only one active refresh per company.
CREATE TABLE IF NOT EXISTS hggg_report_v2_refresh_jobs (
    id CHAR(32) NOT NULL,
    active_slot TINYINT UNSIGNED NULL,
    requested_by INT NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'pending',
    created_at DATETIME(6) NOT NULL,
    started_at DATETIME NULL,
    finished_at DATETIME NULL,
    heartbeat_at DATETIME NULL,
    launched_at DATETIME NULL,
    launch_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    message VARCHAR(500) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY one_active_refresh (active_slot),
    KEY recent_jobs (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hggg_report_v2_refresh_months (
    job_id CHAR(32) NOT NULL,
    report_month CHAR(7) NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'pending',
    attempt_token CHAR(32) NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    error_message VARCHAR(500) NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (job_id, report_month),
    FOREIGN KEY (job_id) REFERENCES hggg_report_v2_refresh_jobs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
