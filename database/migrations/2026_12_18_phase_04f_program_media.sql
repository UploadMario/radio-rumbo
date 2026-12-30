-- Fase 04F.1: identidad multimedia compartida para programas.
-- Ensayar únicamente sobre radio_rumbo_e2e temporal y respaldada.

SET @database_name := DATABASE();
SET @database_guard_sql := IF(
    @database_name = 'radio_rumbo_e2e',
    'SELECT 1',
    'SELECT * FROM __radio_rumbo_04f_wrong_database__'
);
PREPARE database_guard FROM @database_guard_sql;
EXECUTE database_guard;
DEALLOCATE PREPARE database_guard;

CREATE TABLE IF NOT EXISTS program_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(140) NOT NULL,
    slug VARCHAR(160) NOT NULL UNIQUE,
    cover_path VARCHAR(255) NULL,
    cover_alt VARCHAR(180) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @has_profile_id := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @database_name
      AND TABLE_NAME = 'programs'
      AND COLUMN_NAME = 'program_profile_id'
);
SET @add_profile_id_sql := IF(
    @has_profile_id = 0,
    'ALTER TABLE programs ADD COLUMN program_profile_id INT UNSIGNED NULL AFTER slug',
    'SELECT 1'
);
PREPARE add_profile_id FROM @add_profile_id_sql;
EXECUTE add_profile_id;
DEALLOCATE PREPARE add_profile_id;

SET @has_profile_fk := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = @database_name
      AND TABLE_NAME = 'programs'
      AND CONSTRAINT_NAME = 'fk_programs_profile'
);
SET @add_profile_fk_sql := IF(
    @has_profile_fk = 0,
    'ALTER TABLE programs ADD CONSTRAINT fk_programs_profile FOREIGN KEY (program_profile_id) REFERENCES program_profiles(id) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE add_profile_fk FROM @add_profile_fk_sql;
EXECUTE add_profile_fk;
DEALLOCATE PREPARE add_profile_fk;

SET @has_profile_index := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = @database_name
      AND TABLE_NAME = 'programs'
      AND INDEX_NAME = 'idx_programs_profile'
);
SET @add_profile_index_sql := IF(
    @has_profile_index = 0,
    'CREATE INDEX idx_programs_profile ON programs (program_profile_id)',
    'SELECT 1'
);
PREPARE add_profile_index FROM @add_profile_index_sql;
EXECUTE add_profile_index;
DEALLOCATE PREPARE add_profile_index;

INSERT INTO program_profiles (name, slug)
SELECT p.name, p.slug
FROM programs p
LEFT JOIN program_profiles profile ON profile.slug = p.slug
WHERE profile.id IS NULL;

UPDATE programs p
INNER JOIN program_profiles profile ON profile.slug = p.slug
SET p.program_profile_id = profile.id
WHERE p.program_profile_id IS NULL;

SELECT
    (SELECT COUNT(*) FROM program_profiles) AS profiles,
    (SELECT COUNT(*) FROM programs WHERE program_profile_id IS NOT NULL) AS linked_programs;
