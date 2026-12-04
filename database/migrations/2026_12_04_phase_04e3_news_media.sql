-- Fase 04E.3: imagen opcional de portada para noticias.
-- Ejecutar únicamente sobre una instancia respaldada y previamente identificada.
-- La guardia evita aplicar esta DDL sobre la base habitual por accidente.

SET @database_name := DATABASE();
SET @database_guard_sql := IF(
    @database_name = 'radio_rumbo_e2e',
    'SELECT 1',
    'SELECT * FROM __radio_rumbo_04e3_wrong_database__'
);
PREPARE database_guard FROM @database_guard_sql;
EXECUTE database_guard;
DEALLOCATE PREPARE database_guard;

SET @has_image_path := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @database_name
      AND TABLE_NAME = 'news'
      AND COLUMN_NAME = 'image_path'
);
SET @add_image_path_sql := IF(
    @has_image_path = 0,
    'ALTER TABLE news ADD COLUMN image_path VARCHAR(255) NULL AFTER published_at',
    'SELECT 1'
);
PREPARE add_image_path FROM @add_image_path_sql;
EXECUTE add_image_path;
DEALLOCATE PREPARE add_image_path;

SET @has_image_alt := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @database_name
      AND TABLE_NAME = 'news'
      AND COLUMN_NAME = 'image_alt'
);
SET @add_image_alt_sql := IF(
    @has_image_alt = 0,
    'ALTER TABLE news ADD COLUMN image_alt VARCHAR(180) NULL AFTER image_path',
    'SELECT 1'
);
PREPARE add_image_alt FROM @add_image_alt_sql;
EXECUTE add_image_alt;
DEALLOCATE PREPARE add_image_alt;

SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = @database_name
  AND TABLE_NAME = 'news'
  AND COLUMN_NAME IN ('image_path', 'image_alt');
