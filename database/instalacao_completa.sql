-- FIT ZONE 6: INSTALACAO NOVA. IMPORTE SOMENTE ESTE ARQUIVO NA PRIMEIRA INSTALACAO.
-- NUNCA REIMPORTE EM UM BANCO COM ALUNOS SEM FAZER BACKUP.

CREATE DATABASE IF NOT EXISTS fitzone_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fitzone_db;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','student') NOT NULL DEFAULT 'student',
  birth_date DATE NULL,
  phone VARCHAR(25) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role (role,active)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS student_profiles (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  username VARCHAR(45) NOT NULL UNIQUE,
  display_name VARCHAR(120) NULL,
  bio VARCHAR(500) NULL,
  fitness_goal VARCHAR(160) NULL,
  avatar_path VARCHAR(255) NULL,
  profile_visibility ENUM('community','private') NOT NULL DEFAULT 'community',
  privacy_accepted_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(90) NOT NULL UNIQUE,
  description VARCHAR(400) NULL,
  benefits TEXT NULL,
  monthly_price DECIMAL(10,2) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS memberships (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  monthly_price DECIMAL(10,2) NOT NULL,
  status ENUM('active','suspended','ended') NOT NULL DEFAULT 'active',
  start_date DATE NOT NULL,
  end_date DATE NULL,
  billing_day TINYINT UNSIGNED NOT NULL DEFAULT 10,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (plan_id) REFERENCES plans(id),
  INDEX idx_membership_user (user_id,status,start_date),
  INDEX idx_membership_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  membership_id BIGINT UNSIGNED NOT NULL,
  period_month DATE NOT NULL,
  due_date DATE NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','paid','canceled') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (membership_id) REFERENCES memberships(id),
  UNIQUE KEY uq_invoice_period (membership_id,period_month),
  INDEX idx_invoice_due (status,due_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  payment_date DATE NOT NULL,
  payment_method ENUM('cash','pix','card','transfer','other') NOT NULL,
  status ENUM('confirmed','voided') NOT NULL DEFAULT 'confirmed',
  notes VARCHAR(250) NULL,
  recorded_by BIGINT UNSIGNED NOT NULL,
  voided_by BIGINT UNSIGNED NULL,
  voided_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id),
  FOREIGN KEY (recorded_by) REFERENCES users(id),
  FOREIGN KEY (voided_by) REFERENCES users(id),
  INDEX idx_payment_date (status,payment_date),
  INDEX idx_payment_invoice (invoice_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exercises (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(140) NOT NULL UNIQUE,
  muscle_group VARCHAR(80) NOT NULL,
  description VARCHAR(500) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS workout_plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  day_of_week TINYINT UNSIGNED NULL,
  description VARCHAR(500) NULL,
  review_status ENUM('draft','professional_reviewed') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_workout_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS workout_plan_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workout_plan_id BIGINT UNSIGNED NOT NULL,
  exercise_id BIGINT UNSIGNED NOT NULL,
  sets TINYINT UNSIGNED NOT NULL,
  reps VARCHAR(30) NOT NULL,
  rest_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (workout_plan_id) REFERENCES workout_plans(id) ON DELETE CASCADE,
  FOREIGN KEY (exercise_id) REFERENCES exercises(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS workout_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  workout_plan_id BIGINT UNSIGNED NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  notes VARCHAR(500) NULL,
  performed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (workout_plan_id) REFERENCES workout_plans(id) ON DELETE SET NULL,
  INDEX idx_session_user (user_id,performed_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS workout_session_exercises (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workout_session_id BIGINT UNSIGNED NOT NULL,
  exercise_id BIGINT UNSIGNED NOT NULL,
  actual_reps VARCHAR(40) NULL,
  load_kg DECIMAL(7,2) NULL,
  FOREIGN KEY (workout_session_id) REFERENCES workout_sessions(id) ON DELETE CASCADE,
  FOREIGN KEY (exercise_id) REFERENCES exercises(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS posts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  workout_session_id BIGINT UNSIGNED NULL,
  caption TEXT NOT NULL,
  image_path VARCHAR(255) NULL,
  visibility ENUM('community','private') NOT NULL DEFAULT 'community',
  muscle_group VARCHAR(80) NULL,
  duration_minutes SMALLINT UNSIGNED NULL,
  distance_km DECIMAL(7,2) NULL,
  calories_estimate SMALLINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (workout_session_id) REFERENCES workout_sessions(id) ON DELETE SET NULL,
  INDEX idx_posts_feed (visibility,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS post_likes (
  post_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (post_id,user_id),
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS comments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  body VARCHAR(700) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_comment_post (post_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meal_plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  educational_only TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meal_plan_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  meal_plan_id BIGINT UNSIGNED NOT NULL,
  meal_type ENUM('breakfast','morning_snack','lunch','afternoon_snack','dinner','supper') NOT NULL,
  suggestions TEXT NOT NULL,
  FOREIGN KEY (meal_plan_id) REFERENCES meal_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meal_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  meal_type ENUM('breakfast','morning_snack','lunch','afternoon_snack','dinner','supper') NOT NULL,
  description VARCHAR(700) NOT NULL,
  consumed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_meal_logs_user (user_id,consumed_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS water_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  milliliters SMALLINT UNSIGNED NOT NULL,
  consumed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_water_user (user_id,consumed_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ai_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  role ENUM('user','assistant') NOT NULL,
  content TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_ai_user (user_id,id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(80) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  details_json JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_audit_date (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_throttle (email,ip_address,attempted_at)
) ENGINE=InnoDB;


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



CREATE TABLE IF NOT EXISTS student_progress_goals (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  weekly_workouts TINYINT UNSIGNED NOT NULL DEFAULT 3,
  focus VARCHAR(160) NOT NULL DEFAULT 'Constância e bem-estar',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_progress_goal_student FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS student_checkins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  checkin_date DATE NOT NULL,
  energy_level TINYINT UNSIGNED NOT NULL,
  achievement VARCHAR(400) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_student_checkin_day (user_id,checkin_date),
  INDEX idx_student_checkins_date (user_id,checkin_date),
  CONSTRAINT fk_student_checkin_student FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- Catalogo inicial de exercicios
USE fitzone_db;
-- Base para demonstração: planos e preços são criados pelo schema.sql.
-- Importação segura para instalações novas ou existentes, sem credenciais.
INSERT INTO exercises (name,muscle_group,description) VALUES
('Supino reto','Peito','Exercício de empurrar'),('Supino inclinado','Peito','Exercício de empurrar em banco inclinado'),
('Crucifixo','Peito','Movimento de adução dos braços'),('Tríceps corda','Tríceps','Extensão de cotovelo na polia'),
('Puxada frontal','Costas','Puxada na máquina'),('Remada baixa','Costas','Remada na polia'),
('Rosca direta','Bíceps','Flexão de cotovelos'),('Agachamento','Pernas','Agachamento com orientação profissional'),
('Leg press','Pernas','Extensão de pernas na máquina'),('Cadeira extensora','Pernas','Extensão de joelhos na máquina'),
('Prancha','Core','Isometria de tronco'),('Esteira','Cardio','Caminhada ou corrida')
ON DUPLICATE KEY UPDATE muscle_group=VALUES(muscle_group);
