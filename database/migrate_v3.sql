USE fitzone_db;

-- Fit Zone v3: planos por período, estatísticas e personal Plus.
ALTER TABLE plans ADD COLUMN code VARCHAR(16) NULL UNIQUE;
CREATE TABLE IF NOT EXISTS plan_offers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 plan_id BIGINT UNSIGNED NOT NULL,
 term ENUM('monthly','semester','annual') NOT NULL,
 price_total DECIMAL(10,2) NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_offer (plan_id,term),
 FOREIGN KEY (plan_id) REFERENCES plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wellness_profiles (
 user_id BIGINT UNSIGNED PRIMARY KEY,
 weight_kg DECIMAL(5,1) NOT NULL,
 height_cm DECIMAL(5,1) NOT NULL,
 sex_for_estimate ENUM('male','female','unspecified') NOT NULL DEFAULT 'unspecified',
 activity_level ENUM('low','moderate','high') NOT NULL DEFAULT 'moderate',
 goal VARCHAR(160) NOT NULL,
 bmr_estimate DECIMAL(7,1) NULL,
 completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS membership_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 offer_id BIGINT UNSIGNED NOT NULL,
 plus_personal TINYINT(1) NOT NULL DEFAULT 0,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 notes VARCHAR(350) NULL,
 requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 handled_by BIGINT UNSIGNED NULL,
 handled_at DATETIME NULL,
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (offer_id) REFERENCES plan_offers(id),
 FOREIGN KEY (handled_by) REFERENCES users(id),
 INDEX idx_request_status (status,requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS personal_trainers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(120) NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS personal_slots (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 trainer_id BIGINT UNSIGNED NOT NULL,
 starts_at DATETIME NOT NULL,
 capacity TINYINT UNSIGNED NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY (trainer_id) REFERENCES personal_trainers(id),
 UNIQUE KEY uq_trainer_hour (trainer_id,starts_at),
 CONSTRAINT chk_personal_capacity CHECK (capacity BETWEEN 1 AND 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS personal_bookings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slot_id BIGINT UNSIGNED NOT NULL,
 membership_id BIGINT UNSIGNED NOT NULL,
 status ENUM('booked','canceled') NOT NULL DEFAULT 'booked',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_slot_membership (slot_id,membership_id),
 FOREIGN KEY (slot_id) REFERENCES personal_slots(id),
 FOREIGN KEY (membership_id) REFERENCES memberships(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE memberships ADD COLUMN offer_id BIGINT UNSIGNED NULL,
 ADD COLUMN billing_interval_months TINYINT UNSIGNED NOT NULL DEFAULT 1,
 ADD COLUMN contract_end_date DATE NULL,
 ADD COLUMN plus_personal TINYINT(1) NOT NULL DEFAULT 0,
 ADD COLUMN plus_trainer_id BIGINT UNSIGNED NULL,
 ADD COLUMN access_after_payment TINYINT(1) NOT NULL DEFAULT 0,
 ADD CONSTRAINT fk_memberships_offer FOREIGN KEY (offer_id) REFERENCES plan_offers(id),
 ADD CONSTRAINT fk_memberships_trainer FOREIGN KEY (plus_trainer_id) REFERENCES personal_trainers(id);
ALTER TABLE workout_plans ADD COLUMN source VARCHAR(12) NOT NULL DEFAULT 'manual';
ALTER TABLE meal_plans ADD COLUMN source VARCHAR(12) NOT NULL DEFAULT 'manual';

-- Preserve invoices and memberships previously issued; update only catalog.
UPDATE plans SET name='Pro' WHERE name='Premium';
UPDATE plans SET name='Plus' WHERE name='Black';
INSERT INTO plans (name,description,benefits,monthly_price,code,active) VALUES
('Básico','Academia + comunidade','Acesso presencial à academia\nPublicações e fotos no feed',99.90,'basic',1),
('Pro','Academia + ferramentas manuais','Tudo do Básico\nCriar e registrar treinos próprios\nMontar refeições e acompanhar água',120.00,'pro',1),
('Plus','Experiência completa + IA','Tudo do Pro\nTreino e alimentação sugeridos pela IA\nChat Fit Zone AI\nPersonal Plus opcional (+ R$ 40 por mês)',150.00,'plus',1)
ON DUPLICATE KEY UPDATE description=VALUES(description),benefits=VALUES(benefits),monthly_price=VALUES(monthly_price),code=VALUES(code),active=1;
UPDATE plans SET code='basic' WHERE name='Básico' AND code IS NULL;
UPDATE plans SET code='pro' WHERE name='Pro' AND code IS NULL;
UPDATE plans SET code='plus' WHERE name='Plus' AND code IS NULL;
INSERT INTO plan_offers(plan_id,term,price_total)
SELECT p.id, v.term, v.price_total FROM plans p
JOIN (SELECT 'basic' AS code,'monthly' AS term,130.00 AS price_total UNION ALL
 SELECT 'basic','semester',599.40 UNION ALL SELECT 'basic','annual',1198.80 UNION ALL
 SELECT 'pro','monthly',180.00 UNION ALL SELECT 'pro','semester',720.00 UNION ALL SELECT 'pro','annual',1100.00 UNION ALL
 SELECT 'plus','monthly',220.00 UNION ALL SELECT 'plus','semester',900.00 UNION ALL SELECT 'plus','annual',1300.00) v ON v.code=p.code
ON DUPLICATE KEY UPDATE price_total=VALUES(price_total),active=1;
