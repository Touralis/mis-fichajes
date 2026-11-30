-- Actualización de activación y facturación. MySQL/MariaDB.
-- Ejecutar en CADA base de datos, antes de usar el nuevo código.
-- Requiere la estructura previa de usuarios y company_settings. Hacer copia de seguridad.
-- Se puede repetir; no modifica datos ni tarifas existentes.
-- Para el mes inicial, la sesión SQL debe usar la hora local de España.
SET @billing_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='users' AND column_name='is_active')=0, 'ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE billing_stmt FROM @billing_sql; EXECUTE billing_stmt; DEALLOCATE PREPARE billing_stmt;
SET @billing_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='company_settings' AND column_name='allow_employee_deactivation')=0, 'ALTER TABLE company_settings ADD COLUMN allow_employee_deactivation TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE billing_stmt FROM @billing_sql; EXECUTE billing_stmt; DEALLOCATE PREPARE billing_stmt;
CREATE TABLE IF NOT EXISTS monthly_employee_usage (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 month VARCHAR(7) NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 first_active_at TIMESTAMP NOT NULL,
 created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
 UNIQUE KEY monthly_employee_usage_month_user_id_unique (month,user_id),
 CONSTRAINT monthly_employee_usage_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
INSERT IGNORE INTO monthly_employee_usage (month,user_id,first_active_at,created_at,updated_at)
 SELECT DATE_FORMAT(NOW(),'%Y-%m'), id, NOW(), NOW(), NOW() FROM users WHERE role='employee' AND is_active=1;
CREATE TABLE IF NOT EXISTS billing_clients (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(255) NOT NULL, source VARCHAR(255) NULL,
 token_hash VARCHAR(64) NOT NULL UNIQUE,
 included_employees INT UNSIGNED NOT NULL DEFAULT 0, base_cents INT UNSIGNED NOT NULL DEFAULT 0, extra_cents INT UNSIGNED NOT NULL DEFAULT 0,
 last_sync_at TIMESTAMP NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS billing_client_months (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 client_id BIGINT UNSIGNED NOT NULL, month VARCHAR(7) NOT NULL,
 employees INT UNSIGNED NOT NULL, included_employees INT UNSIGNED NOT NULL, base_cents INT UNSIGNED NOT NULL, extra_cents INT UNSIGNED NOT NULL,
 created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
 UNIQUE KEY billing_client_months_client_id_month_unique (client_id,month),
 CONSTRAINT billing_client_months_client_id_foreign FOREIGN KEY (client_id) REFERENCES billing_clients(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS billing_local_months (
 month VARCHAR(7) NOT NULL PRIMARY KEY,
 included_employees INT UNSIGNED NOT NULL, base_cents INT UNSIGNED NOT NULL, extra_cents INT UNSIGNED NOT NULL,
 created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS billing_local_plan (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 included_employees INT UNSIGNED NOT NULL DEFAULT 0, base_cents INT UNSIGNED NOT NULL DEFAULT 0, extra_cents INT UNSIGNED NOT NULL DEFAULT 0,
 synced_at TIMESTAMP NULL, last_attempt_at TIMESTAMP NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;
SET @billing_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='billing_local_plan' AND column_name='last_attempt_at')=0, 'ALTER TABLE billing_local_plan ADD COLUMN last_attempt_at TIMESTAMP NULL', 'SELECT 1');
PREPARE billing_stmt FROM @billing_sql; EXECUTE billing_stmt; DEALLOCATE PREPARE billing_stmt;
-- Registrar las migraciones evita que Laravel vuelva a intentar aplicar el SQL.
SET @billing_batch = (SELECT COALESCE(MAX(batch),0)+1 FROM migrations);
INSERT INTO migrations (migration,batch)
 SELECT '2026_11_30_000000_add_employee_activation',@billing_batch WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration='2026_11_30_000000_add_employee_activation');
INSERT INTO migrations (migration,batch)
 SELECT '2026_11_30_000001_create_monthly_employee_usage',@billing_batch WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration='2026_11_30_000001_create_monthly_employee_usage');
INSERT INTO migrations (migration,batch)
 SELECT '2026_11_30_000002_create_billing_tables',@billing_batch WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration='2026_11_30_000002_create_billing_tables');
