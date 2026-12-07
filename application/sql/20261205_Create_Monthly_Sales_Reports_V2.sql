-- The application database is the company boundary for this installation.
CREATE TABLE IF NOT EXISTS hggg_report_v2_generation_runs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    report_month CHAR(7) NOT NULL,
    revision INT UNSIGNED NOT NULL,
    requested_by INT NOT NULL,
    requested_at DATETIME NOT NULL,
    finished_at DATETIME NULL,
    status VARCHAR(24) NOT NULL,
    source_hashes TEXT NOT NULL,
    validation_issues LONGTEXT,
    result_snapshot LONGTEXT,
    private_state_json LONGTEXT,
    PRIMARY KEY (id),
    UNIQUE KEY report_revision (report_month, revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hggg_report_v2_monthly_results (
    report_month CHAR(7) NOT NULL,
    active_run_id BIGINT UNSIGNED NOT NULL,
    needs_rebuild TINYINT(1) NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (report_month),
    FOREIGN KEY (active_run_id) REFERENCES hggg_report_v2_generation_runs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
