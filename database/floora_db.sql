-- ============================================================
--  Floora – Your Cycle Companion
--  Database schema + seed data
--  Import this file in phpMyAdmin (or: mysql -u root < floora_db.sql)
-- ============================================================

CREATE DATABASE IF NOT EXISTS floora_db
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE floora_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS daily_log_symptoms;
DROP TABLE IF EXISTS daily_logs;
DROP TABLE IF EXISTS reminders;
DROP TABLE IF EXISTS periods;
DROP TABLE IF EXISTS cycle_settings;
DROP TABLE IF EXISTS symptoms;
DROP TABLE IF EXISTS moods;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- users
-- ------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(80)  NOT NULL,
  email         VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- cycle_settings (one row per user)
-- ------------------------------------------------------------
CREATE TABLE cycle_settings (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id             INT UNSIGNED NOT NULL,
  cycle_length        TINYINT UNSIGNED NOT NULL DEFAULT 28,
  period_length       TINYINT UNSIGNED NOT NULL DEFAULT 5,
  reminders_enabled   TINYINT(1) NOT NULL DEFAULT 1,
  reminder_days_before TINYINT UNSIGNED NOT NULL DEFAULT 2,
  reminder_time       TIME NOT NULL DEFAULT '09:00:00',
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_settings_user (user_id),
  CONSTRAINT fk_settings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- periods
-- ------------------------------------------------------------
CREATE TABLE periods (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date   DATE NULL,
  flow       ENUM('light','medium','heavy') NOT NULL DEFAULT 'medium',
  notes      VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_period_start (user_id, start_date),
  KEY idx_periods_user (user_id, start_date),
  CONSTRAINT fk_periods_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- symptoms (reference data)
-- ------------------------------------------------------------
CREATE TABLE symptoms (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(60) NOT NULL,
  icon       VARCHAR(16) NOT NULL DEFAULT '🌸',
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_symptoms_name (name)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- moods (reference data)
-- ------------------------------------------------------------
CREATE TABLE moods (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(40) NOT NULL,
  icon       VARCHAR(16) NOT NULL DEFAULT '🙂',
  color      VARCHAR(20) NOT NULL DEFAULT '#DCD5F5',
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_moods_name (name)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- daily_logs (one row per user per day)
-- ------------------------------------------------------------
CREATE TABLE daily_logs (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  log_date     DATE NOT NULL,
  mood_id      INT UNSIGNED NULL,
  energy_level TINYINT UNSIGNED NULL,
  pain_level   TINYINT UNSIGNED NULL,
  notes        TEXT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_log_user_date (user_id, log_date),
  KEY idx_logs_user_date (user_id, log_date),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_logs_mood FOREIGN KEY (mood_id) REFERENCES moods (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- daily_log_symptoms (many-to-many join)
-- ------------------------------------------------------------
CREATE TABLE daily_log_symptoms (
  log_id     INT UNSIGNED NOT NULL,
  symptom_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (log_id, symptom_id),
  CONSTRAINT fk_dls_log FOREIGN KEY (log_id) REFERENCES daily_logs (id) ON DELETE CASCADE,
  CONSTRAINT fk_dls_symptom FOREIGN KEY (symptom_id) REFERENCES symptoms (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- reminders
-- ------------------------------------------------------------
CREATE TABLE reminders (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  title        VARCHAR(120) NOT NULL,
  type         ENUM('period','ovulation','custom') NOT NULL DEFAULT 'period',
  remind_on    DATE NULL,
  days_before  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  time_of_day  TIME NOT NULL DEFAULT '09:00:00',
  message      VARCHAR(255) NULL,
  is_enabled   TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reminders_user (user_id, is_enabled),
  CONSTRAINT fk_reminders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  REFERENCE DATA
-- ============================================================
INSERT INTO symptoms (name, icon, sort_order) VALUES
  ('Cramps', '🌀', 1),
  ('Headache', '🤕', 2),
  ('Acne', '✨', 3),
  ('Bloating', '🎈', 4),
  ('Fatigue', '😴', 5),
  ('Back pain', '🦴', 6),
  ('Breast tenderness', '💗', 7);

INSERT INTO moods (name, icon, color, sort_order) VALUES
  ('Happy', '😊', '#F7C6D0', 1),
  ('Sad', '😢', '#DCD5F5', 2),
  ('Anxious', '😟', '#FFE3D3', 3),
  ('Irritated', '😤', '#FFD6CC', 4),
  ('Calm', '😌', '#D6F1EC', 5),
  ('Energetic', '⚡', '#FFF1B8', 6);

-- ============================================================
--  DEMO ACCOUNT  (email: demo@floora.app / password: Floora123!)
--  All demo dates are relative to CURDATE(), so the dashboard
--  always looks alive no matter when the database is imported.
-- ============================================================
INSERT INTO users (name, email, password_hash) VALUES
  ('Maya Chen', 'demo@floora.app', '$2y$10$.IHmZay7V0T/k.V6qcS3ouKJGM1yE/8Kkda3faSvHk9JpIGQmJOtO');

SET @demo = (SELECT id FROM users WHERE email = 'demo@floora.app');

INSERT INTO cycle_settings (user_id, cycle_length, period_length, reminders_enabled, reminder_days_before, reminder_time)
VALUES (@demo, 28, 5, 1, 2, '09:00:00');

-- Seven logged periods, roughly 28 days apart. The most recent one
-- started 26 days ago, so the demo is in the luteal phase with the
-- next period only a couple of days away.
INSERT INTO periods (user_id, start_date, end_date, flow, notes) VALUES
  (@demo, CURDATE() - INTERVAL 194 DAY, CURDATE() - INTERVAL 190 DAY, 'medium', NULL),
  (@demo, CURDATE() - INTERVAL 166 DAY, CURDATE() - INTERVAL 162 DAY, 'medium', NULL),
  (@demo, CURDATE() - INTERVAL 138 DAY, CURDATE() - INTERVAL 134 DAY, 'light',  'Stressful month, lighter flow.'),
  (@demo, CURDATE() - INTERVAL 111 DAY, CURDATE() - INTERVAL 107 DAY, 'heavy',  NULL),
  (@demo, CURDATE() - INTERVAL  83 DAY, CURDATE() - INTERVAL  80 DAY, 'light',  NULL),
  (@demo, CURDATE() - INTERVAL  55 DAY, CURDATE() - INTERVAL  51 DAY, 'medium', NULL),
  (@demo, CURDATE() - INTERVAL  26 DAY, CURDATE() - INTERVAL  22 DAY, 'heavy',  'Cramps were strong on day one.');

SET @happy     = (SELECT id FROM moods WHERE name = 'Happy');
SET @sad       = (SELECT id FROM moods WHERE name = 'Sad');
SET @anxious   = (SELECT id FROM moods WHERE name = 'Anxious');
SET @irritated = (SELECT id FROM moods WHERE name = 'Irritated');
SET @calm      = (SELECT id FROM moods WHERE name = 'Calm');
SET @energetic = (SELECT id FROM moods WHERE name = 'Energetic');

INSERT INTO daily_logs (user_id, log_date, mood_id, energy_level, pain_level, notes) VALUES
  (@demo, CURDATE() - INTERVAL   0 DAY, @happy,     4, 1, 'Feeling calm and focused today. Almost time for my period — being gentle with myself.'),
  (@demo, CURDATE() - INTERVAL   1 DAY, @calm,      3, 1, NULL),
  (@demo, CURDATE() - INTERVAL   2 DAY, @anxious,   2, 2, 'A little crampy and tired.'),
  (@demo, CURDATE() - INTERVAL   3 DAY, @irritated, 2, 3, 'Cramps are starting. Craving chocolate.'),
  (@demo, CURDATE() - INTERVAL   4 DAY, @sad,       2, 2, 'Bloated and emotional today.'),
  (@demo, CURDATE() - INTERVAL   6 DAY, @anxious,   2, 1, NULL),
  (@demo, CURDATE() - INTERVAL   8 DAY, @irritated, 3, 1, 'Skin is acting up a little.'),
  (@demo, CURDATE() - INTERVAL  10 DAY, @calm,      3, 1, NULL),
  (@demo, CURDATE() - INTERVAL  12 DAY, @happy,     4, 0, 'Energy is back!'),
  (@demo, CURDATE() - INTERVAL  14 DAY, @energetic, 5, 0, 'Ovulation window — feeling great.'),
  (@demo, CURDATE() - INTERVAL  16 DAY, @energetic, 5, 0, NULL),
  (@demo, CURDATE() - INTERVAL  18 DAY, @happy,     4, 1, NULL),
  (@demo, CURDATE() - INTERVAL  20 DAY, @calm,      4, 1, NULL),
  (@demo, CURDATE() - INTERVAL  22 DAY, @happy,     4, 0, 'Period just ended, feeling fresh.'),
  (@demo, CURDATE() - INTERVAL  23 DAY, @calm,      3, 1, NULL),
  (@demo, CURDATE() - INTERVAL  24 DAY, @irritated, 2, 3, 'Heavy flow day.'),
  (@demo, CURDATE() - INTERVAL  25 DAY, @sad,       2, 4, 'Cramps and back pain.'),
  (@demo, CURDATE() - INTERVAL  26 DAY, @irritated, 2, 4, 'Period started today. Resting with a heat pad.'),
  (@demo, CURDATE() - INTERVAL  28 DAY, @happy,     4, 0, NULL),
  (@demo, CURDATE() - INTERVAL  30 DAY, @calm,      4, 1, NULL),
  (@demo, CURDATE() - INTERVAL  33 DAY, @happy,     4, 0, NULL),
  (@demo, CURDATE() - INTERVAL  36 DAY, @calm,      3, 1, NULL),
  (@demo, CURDATE() - INTERVAL  40 DAY, @happy,     4, 1, NULL),
  (@demo, CURDATE() - INTERVAL  45 DAY, @energetic, 5, 0, NULL),
  (@demo, CURDATE() - INTERVAL  50 DAY, @calm,      3, 1, NULL),
  (@demo, CURDATE() - INTERVAL  55 DAY, @irritated, 2, 3, 'First day of my period.'),
  (@demo, CURDATE() - INTERVAL  56 DAY, @sad,       2, 4, NULL),
  (@demo, CURDATE() - INTERVAL  58 DAY, @calm,      3, 2, NULL),
  (@demo, CURDATE() - INTERVAL  62 DAY, @happy,     4, 0, NULL),
  (@demo, CURDATE() - INTERVAL  66 DAY, @calm,      3, 1, NULL),
  (@demo, CURDATE() - INTERVAL  70 DAY, @happy,     4, 1, NULL),
  (@demo, CURDATE() - INTERVAL  75 DAY, @energetic, 5, 0, NULL),
  (@demo, CURDATE() - INTERVAL  80 DAY, @calm,      4, 1, NULL),
  (@demo, CURDATE() - INTERVAL  83 DAY, @irritated, 2, 3, NULL),
  (@demo, CURDATE() - INTERVAL  84 DAY, @sad,       2, 3, NULL),
  (@demo, CURDATE() - INTERVAL  88 DAY, @happy,     4, 0, NULL),
  (@demo, CURDATE() - INTERVAL  94 DAY, @calm,      3, 1, NULL),
  (@demo, CURDATE() - INTERVAL 100 DAY, @happy,     4, 0, NULL);

-- Attach symptoms to the demo logs using a small mapping table.
CREATE TEMPORARY TABLE demo_symptom_map (day_offset INT, symptom_name VARCHAR(60));

INSERT INTO demo_symptom_map (day_offset, symptom_name) VALUES
  (26, 'Cramps'), (26, 'Fatigue'),
  (25, 'Cramps'), (25, 'Back pain'), (25, 'Fatigue'),
  (24, 'Cramps'), (24, 'Back pain'), (24, 'Bloating'),
  (23, 'Fatigue'), (23, 'Bloating'),
  (20, 'Bloating'),
  (18, 'Acne'),
  (10, 'Bloating'),
  (8,  'Acne'),
  (6,  'Fatigue'), (6, 'Breast tenderness'),
  (4,  'Bloating'), (4, 'Breast tenderness'),
  (3,  'Cramps'), (3, 'Headache'),
  (2,  'Headache'), (2, 'Fatigue'),
  (1,  'Fatigue'),
  (30, 'Bloating'),
  (36, 'Acne'),
  (50, 'Fatigue'),
  (55, 'Cramps'), (55, 'Back pain'),
  (56, 'Cramps'), (56, 'Headache'),
  (58, 'Bloating'),
  (70, 'Bloating'),
  (83, 'Cramps'), (83, 'Back pain'), (83, 'Fatigue'),
  (84, 'Cramps'), (84, 'Headache'),
  (94, 'Acne');

INSERT INTO daily_log_symptoms (log_id, symptom_id)
SELECT l.id, s.id
FROM demo_symptom_map m
JOIN daily_logs l ON l.user_id = @demo
  AND l.log_date = CURDATE() - INTERVAL m.day_offset DAY
JOIN symptoms s ON s.name = m.symptom_name;

DROP TEMPORARY TABLE demo_symptom_map;

INSERT INTO reminders (user_id, title, type, remind_on, days_before, time_of_day, message, is_enabled) VALUES
  (@demo, 'Period starting soon', 'period', NULL, 2, '09:00:00', 'Your period is expected in 2 days. Time to stock up on essentials.', 1),
  (@demo, 'Ovulation window', 'ovulation', NULL, 0, '10:00:00', 'Your estimated fertile window is opening.', 1),
  (@demo, 'Evening check-in', 'custom', CURDATE(), 0, '20:00:00', 'Take a minute to log your mood and symptoms.', 0);
