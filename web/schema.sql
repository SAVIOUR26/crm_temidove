-- ============================================================
-- Temidove CRM — online web app
-- MySQL schema
-- ============================================================
--
-- Translates lib/database/database.dart (the Flutter desktop app's
-- Drift/SQLite schema) to MySQL for the web version. See /CLAUDE.md
-- (repo root) and web/CLAUDE.md for the full rationale — short version:
-- Departments (courses) -> Batches (a named cohort: instructor + level +
-- cycle + fee, the concept the old PHP app never had) -> Students enroll
-- into a Batch via Enrollments -> Payments is a generated schedule, one
-- row per month of the batch's duration.
--
-- Unlike the Drift schema, this uses normal AUTO_INCREMENT ints (no
-- multi-writer offline sync to worry about here — this app IS the
-- single online source of truth; the Windows desktop app is a separate,
-- disconnected tool for now).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- staff — admin/manager/secretary/instructor accounts
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS staff (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(150)        NOT NULL,
    email           VARCHAR(150)        NOT NULL UNIQUE,
    phone           VARCHAR(30)         NULL,
    role            ENUM('admin','manager','secretary','instructor') NOT NULL DEFAULT 'secretary',
    password_hash   VARCHAR(255)        NOT NULL,
    status          ENUM('active','suspended') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- departments — courses on offer (English, Accounting, ...)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS departments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(150)        NOT NULL,
    description     TEXT                NULL,
    standard_price  DECIMAL(12,2)       NOT NULL DEFAULT 0,
    duration_weeks  INT UNSIGNED        NULL,
    is_active       TINYINT(1)          NOT NULL DEFAULT 1,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- batches — a running cohort: instructor + level + cycle + fee.
-- The entity the old PHP app ("offer 1/2/3") and the Excel trackers
-- (named sheets like "Ruth_English_Level1_B4") each informally encoded
-- in their own incompatible way. See legacy/NOTES.md.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS batches (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    department_id       INT UNSIGNED        NOT NULL,
    instructor_staff_id INT UNSIGNED        NULL,
    label               VARCHAR(150)        NULL COMMENT 'friendly display name, e.g. "English Level 2 - Morning"',
    level               VARCHAR(100)        NULL COMMENT 'free text on purpose - levels vary per department',
    cycle_start         DATE                NULL,
    duration_months     INT UNSIGNED        NOT NULL DEFAULT 3,
    monthly_fee         DECIMAL(12,2)       NOT NULL,
    status              ENUM('upcoming','active','completed','cancelled') NOT NULL DEFAULT 'upcoming',
    created_at          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_batches_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    CONSTRAINT fk_batches_instructor FOREIGN KEY (instructor_staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- students — a prospective or enrolled student. Can log in to the
-- student portal once password_hash is set (see password_resets).
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS students (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name          VARCHAR(100)        NOT NULL,
    last_name           VARCHAR(100)        NOT NULL,
    phone               VARCHAR(30)         NOT NULL,
    email               VARCHAR(150)        NULL UNIQUE COMMENT 'login identifier for the student portal; NULL = no portal access yet',
    password_hash       VARCHAR(255)        NULL COMMENT 'NULL until the student sets a password via their portal invite',
    status              ENUM('waiting','started','completed','cancelled') NOT NULL DEFAULT 'waiting',
    assigned_staff_id   INT UNSIGNED        NULL,
    notes               TEXT                NULL,
    created_at          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_students_staff FOREIGN KEY (assigned_staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- enrollments — links a student to a batch. One student can have
-- several over time (re-enrolling for a higher level, etc).
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS enrollments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id      INT UNSIGNED        NOT NULL,
    batch_id        INT UNSIGNED        NOT NULL,
    custom_fee      DECIMAL(12,2)       NULL COMMENT 'overrides batches.monthly_fee for this student only - discounts, custom arrangements',
    enrolled_on     DATE                NOT NULL,
    start_date      DATE                NULL,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_enrollments_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_enrollments_batch FOREIGN KEY (batch_id) REFERENCES batches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- payments — one scheduled installment. Generated when a student
-- enrolls (one row per month of the batch's duration), replacing the
-- Excel sheet's fixed Month 1/2/3 columns with an open-ended schedule.
-- 'overdue' is NEVER stored - it's computed at read time from due_date
-- vs today, same as the Flutter app's PaymentDao.effectiveStatus.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id           INT UNSIGNED        NOT NULL,
    due_date                DATE                NOT NULL,
    expected_amount         DECIMAL(12,2)       NOT NULL,
    paid_amount             DECIMAL(12,2)       NOT NULL DEFAULT 0,
    status                  ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending',
    date_paid               DATETIME            NULL,
    agent_name              VARCHAR(150)        NULL COMMENT 'mobile money agent/channel the student paid through',
    agent_phone             VARCHAR(30)         NULL,
    recorded_by_staff_id    INT UNSIGNED        NULL,
    notes                   TEXT                NULL,
    created_at              TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_enrollment FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_staff FOREIGN KEY (recorded_by_staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- reminder_log — a payment reminder was sent, and through which
-- channel, so two staff don't message the same overdue student twice.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reminder_log (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id          INT UNSIGNED        NOT NULL,
    sent_by_staff_id    INT UNSIGNED        NULL,
    channel             ENUM('whatsapp','sms','email') NOT NULL DEFAULT 'whatsapp',
    sent_at             TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reminder_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
    CONSTRAINT fk_reminder_staff FOREIGN KEY (sent_by_staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- password_resets — one row per reset/portal-invite request, for
-- either a staff or a student account. Only a SHA-256 hash of the
-- token is stored, same pattern as temidove.com.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_resets (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_type      ENUM('staff','student') NOT NULL,
    actor_id        INT UNSIGNED        NOT NULL,
    token_hash      VARCHAR(255)        NOT NULL,
    expires_at      DATETIME            NOT NULL,
    used_at         DATETIME            NULL,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- activity_log — feeds each dashboard's "Recent Activities" list.
-- Deliberately generic (one row per notable action) rather than a
-- dedicated table per event type.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    staff_id        INT UNSIGNED        NULL,
    action          VARCHAR(255)        NOT NULL COMMENT 'short human-readable description, e.g. "New student registered"',
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activity_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Seed data
-- ------------------------------------------------------------

-- Same 4 subject groupings used on temidove.com's online course
-- catalogue (seed-institution-courses.sql) - one physical institution,
-- kept consistent across both systems.
INSERT INTO departments (name, description, standard_price, duration_weeks) VALUES
('English Language', 'Spoken and written English for work, study, and everyday life.', 150000, 12),
('Accounting', 'Core bookkeeping and accounting skills for small businesses and everyday finance.', 180000, 12),
('Business Management', 'Planning, budgeting, staff management, and day-to-day operations.', 180000, 12),
('Advanced Computer Skills', 'Office software, file management, internet tools, and troubleshooting.', 150000, 8),
('Programming', 'Python and Java fundamentals for beginners entering software development.', 220000, 16),
('Website Design', 'HTML, CSS, JavaScript and PHP for building real websites.', 220000, 16),
('Video Editing', 'Full video editing workflow using industry-standard software.', 180000, 10),
('Graphics', 'Graphic design - layout, colour, typography, and branding.', 180000, 10),
('Camera Shooting', 'Camera fundamentals, composition, lighting and shot planning.', 150000, 8),
('Digital Marketing', 'Social media marketing, content strategy, and online advertising.', 180000, 10),
('Art Painting', 'Colour theory, brush technique, and composition.', 120000, 10),
('Nail Art', 'Manicure fundamentals, nail care, and creative nail art design.', 150000, 8),
('Makeup Art', 'Foundational and advanced makeup application techniques.', 150000, 8),
('Henna Art', 'Traditional and modern henna design techniques.', 120000, 6),
('Hair Dressing', 'Cutting, styling, treatments, and client care.', 180000, 12);

-- Default admin login: admin@temidove.com / ChangeMe!2026
-- Password hash below is bcrypt for "ChangeMe!2026" - change it
-- immediately after first login (same seeded password as temidove.com,
-- for a consistent handoff - CHANGE BOTH independently in production).
INSERT INTO staff (full_name, email, password_hash, role) VALUES
('Temidove Admin', 'admin@temidove.com', '$2b$10$LCFrI44gNpYjsEywT1ioOeWizEoZL0Uj58GMycctREyc0n93sWwEq', 'admin');
