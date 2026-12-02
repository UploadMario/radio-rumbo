-- Fase 04E.2: rol Editorial. Ejecutar solo sobre la base objetivo tras respaldo.
-- No ejecutar en radio_rumbo sin revisar el plan de recuperación.
-- La DDL de CHECK no debe considerarse reversible mediante una transacción.
SET @has_role_check := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'roles'
      AND CONSTRAINT_NAME = 'chk_roles_name'
);
SET @has_editorial_check := (
    SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'chk_roles_name'
      AND CHECK_CLAUSE LIKE '%Editorial%'
);
SET @drop_check_sql := IF(@has_role_check > 0 AND @has_editorial_check = 0,
    'ALTER TABLE roles DROP CONSTRAINT chk_roles_name', 'SELECT 1');
PREPARE drop_check FROM @drop_check_sql;
EXECUTE drop_check;
DEALLOCATE PREPARE drop_check;

SET @add_check_sql := IF(@has_editorial_check = 0,
    'ALTER TABLE roles ADD CONSTRAINT chk_roles_name CHECK (name IN (''Super Admin'', ''Admin'', ''Editorial''))',
    'SELECT 1');
PREPARE add_check FROM @add_check_sql;
EXECUTE add_check;
DEALLOCATE PREPARE add_check;

INSERT INTO roles (name)
SELECT 'Editorial'
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'Editorial');

-- Recuperación: restaurar la copia de seguridad de roles/schema si la DDL falla;
-- no ejecutar DROP/DELETE para intentar revertir parcialmente la migración.
