-- Fase 04E.2: rol Editorial. Ejecutar solo sobre la base objetivo tras respaldo.
-- Esta migración es manual y no debe ejecutarse sobre radio_rumbo ni producción.
-- La DDL de CHECK no debe considerarse reversible mediante una transacción.

SET @database_name := DATABASE();
SET @database_guard_sql := IF(
    @database_name = 'radio_rumbo_e2e',
    'SELECT 1',
    'SELECT * FROM __radio_rumbo_04e2_wrong_database__'
);
PREPARE database_guard FROM @database_guard_sql;
EXECUTE database_guard;
DEALLOCATE PREPARE database_guard;

SET @super_admin_count := (
    SELECT COUNT(*) FROM roles WHERE name = 'Super Admin'
);
SET @admin_count := (
    SELECT COUNT(*) FROM roles WHERE name = 'Admin'
);
SET @unknown_role_count := (
    SELECT COUNT(*)
    FROM roles
    WHERE name NOT IN ('Super Admin', 'Admin', 'Editorial')
);
SET @role_check_count := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = @database_name
      AND TABLE_NAME = 'roles'
      AND CONSTRAINT_NAME = 'chk_roles_name'
);
SET @role_check_clause := (
    SELECT LOWER(
        REPLACE(
            REPLACE(
                REPLACE(
                    REPLACE(
                        REPLACE(LOWER(cc.CHECK_CLAUSE), '`', ''),
                        'super admin', 'super_admin_literal'
                    ),
                    ' ', ''
                ),
                '(', ''
            ),
            ')', ''
        )
    )
    FROM information_schema.CHECK_CONSTRAINTS cc
    WHERE cc.CONSTRAINT_SCHEMA = @database_name
      AND cc.CONSTRAINT_NAME = 'chk_roles_name'
    LIMIT 1
);
SET @role_check_clause := REPLACE(@role_check_clause, 'super_admin_literal', 'super admin');
SET @role_check_state := CASE
    WHEN @role_check_count = 0 THEN 'none'
    WHEN @role_check_clause = 'namein''super admin'',''admin''' THEN 'legacy'
    WHEN @role_check_clause = 'namein''super admin'',''admin'',''editorial''' THEN 'current'
    ELSE 'unexpected'
END;

-- Falla de forma segura antes de cualquier DDL si faltan roles base o el CHECK no es conocido.
SET @precondition_sql := IF(
    @super_admin_count <> 1 OR @admin_count <> 1 OR @unknown_role_count <> 0
        OR @role_check_state = 'unexpected',
    'SELECT * FROM __radio_rumbo_04e2_precondition_failed__',
    'SELECT 1'
);
PREPARE precondition_check FROM @precondition_sql;
EXECUTE precondition_check;
DEALLOCATE PREPARE precondition_check;

SET @migrate_check_sql := IF(
    @role_check_state = 'legacy',
    'ALTER TABLE roles DROP CONSTRAINT chk_roles_name, ADD CONSTRAINT chk_roles_name CHECK (name IN (''Super Admin'', ''Admin'', ''Editorial''))',
    IF(
        @role_check_state = 'none',
        'ALTER TABLE roles ADD CONSTRAINT chk_roles_name CHECK (name IN (''Super Admin'', ''Admin'', ''Editorial''))',
        'SELECT 1'
    )
);
PREPARE migrate_check FROM @migrate_check_sql;
EXECUTE migrate_check;
DEALLOCATE PREPARE migrate_check;

INSERT INTO roles (name)
SELECT 'Editorial'
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'Editorial');

-- Comprobación posterior: los tres roles deben existir exactamente una vez.
SET @final_role_count := (
    SELECT COUNT(*)
    FROM roles
    WHERE name IN ('Super Admin', 'Admin', 'Editorial')
);
SET @final_check_sql := IF(
    @final_role_count = 3,
    'SELECT 1',
    'SELECT * FROM __radio_rumbo_04e2_postcondition_failed__'
);
PREPARE final_check FROM @final_check_sql;
EXECUTE final_check;
DEALLOCATE PREPARE final_check;

-- Recuperación: restaurar la copia de seguridad de roles/schema si la DDL falla;
-- no ejecutar DROP/DELETE para intentar revertir parcialmente la migración.
