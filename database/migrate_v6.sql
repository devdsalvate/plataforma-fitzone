-- FIT ZONE 6: acompanhamento de consistência e conquistas do próprio aluno.
-- Seguro para reaplicação; não remove registros existentes.
USE fitzone_db;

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
