-- Additive feature columns for the existing sirms_db schema.
-- Back up the database before importing this file.
-- Seed official RIM academic programmes; intake cohorts are added separately.

CREATE TABLE IF NOT EXISTS sirms_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @sirms_has_guardian_name = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'guardian_name'
);
SET @sirms_sql = IF(
    @sirms_has_guardian_name = 0,
    'ALTER TABLE students ADD COLUMN guardian_name VARCHAR(150) NULL AFTER village_id',
    'SELECT 1'
);
PREPARE sirms_stmt FROM @sirms_sql;
EXECUTE sirms_stmt;
DEALLOCATE PREPARE sirms_stmt;

INSERT INTO programmes (programme_code, programme_name, is_available)
SELECT catalogue.programme_code, catalogue.programme_name, 1
FROM (
    SELECT 'MBA' AS programme_code, 'Master of Business Administration (MBA)' AS programme_name
    UNION ALL SELECT 'PGDA', 'Postgraduate Diploma in Accounting (PGDA)'
    UNION ALL SELECT 'DIT', 'Diploma in Information Technology (DIT)'
    UNION ALL SELECT 'DFM', 'Diploma in Financial Management (DFM)'
    UNION ALL SELECT 'DIT-CE', 'Diploma in Information Technology - Continuing Education (DIT-CE)'
    UNION ALL SELECT 'DFM-CE', 'Diploma in Financial Management - Continuing Education (DFM-CE)'
    UNION ALL SELECT 'CIA', 'Certificate in Accounting (CiA)'
) AS catalogue
WHERE NOT EXISTS (
    SELECT 1 FROM programmes existing
    WHERE existing.programme_code = catalogue.programme_code
);

UPDATE programmes
SET programme_name = CASE programme_code
        WHEN 'MBA' THEN 'Master of Business Administration (MBA)'
        WHEN 'PGDA' THEN 'Postgraduate Diploma in Accounting (PGDA)'
        WHEN 'DIT' THEN 'Diploma in Information Technology (DIT)'
        WHEN 'DFM' THEN 'Diploma in Financial Management (DFM)'
        WHEN 'DIT-CE' THEN 'Diploma in Information Technology - Continuing Education (DIT-CE)'
        WHEN 'DFM-CE' THEN 'Diploma in Financial Management - Continuing Education (DFM-CE)'
        WHEN 'CIA' THEN 'Certificate in Accounting (CiA)'
    END,
    is_available = 1
WHERE programme_code IN ('MBA', 'PGDA', 'DIT', 'DFM', 'DIT-CE', 'DFM-CE', 'CIA');

SET @sirms_has_guardian_phone = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'guardian_phone'
);
SET @sirms_sql = IF(
    @sirms_has_guardian_phone = 0,
    'ALTER TABLE students ADD COLUMN guardian_phone VARCHAR(30) NULL AFTER guardian_name',
    'SELECT 1'
);
PREPARE sirms_stmt FROM @sirms_sql;
EXECUTE sirms_stmt;
DEALLOCATE PREPARE sirms_stmt;

SET @sirms_has_last_school = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'last_school_attended'
);
SET @sirms_sql = IF(
    @sirms_has_last_school = 0,
    'ALTER TABLE students ADD COLUMN last_school_attended VARCHAR(150) NULL AFTER guardian_phone',
    'SELECT 1'
);
PREPARE sirms_stmt FROM @sirms_sql;
EXECUTE sirms_stmt;
DEALLOCATE PREPARE sirms_stmt;

SET @sirms_has_enrolment_period = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'enrolment_period'
);
SET @sirms_sql = IF(
    @sirms_has_enrolment_period = 0,
    'ALTER TABLE students ADD COLUMN enrolment_period VARCHAR(30) NULL AFTER last_school_attended',
    'SELECT 1'
);
PREPARE sirms_stmt FROM @sirms_sql;
EXECUTE sirms_stmt;
DEALLOCATE PREPARE sirms_stmt;

SET @sirms_has_profile_picture = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'profile_picture'
);
SET @sirms_sql = IF(
    @sirms_has_profile_picture = 0,
    'ALTER TABLE students ADD COLUMN profile_picture VARCHAR(40) NULL AFTER enrolment_period',
    'SELECT 1'
);
PREPARE sirms_stmt FROM @sirms_sql;
EXECUTE sirms_stmt;
DEALLOCATE PREPARE sirms_stmt;
