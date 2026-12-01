-- Ejecutar antes de desplegar el código en cada base de datos MySQL/MariaDB.
SET @pause_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='attendance_records' AND column_name='paused_after')=0, 'ALTER TABLE attendance_records ADD COLUMN paused_after TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE pause_stmt FROM @pause_sql; EXECUTE pause_stmt; DEALLOCATE PREPARE pause_stmt;
INSERT INTO migrations (migration, batch) SELECT '2026_12_01_000000_add_paused_after_to_attendance_records', (SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations) WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration='2026_12_01_000000_add_paused_after_to_attendance_records');
