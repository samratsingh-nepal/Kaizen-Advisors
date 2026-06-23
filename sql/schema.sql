-- ============================================================
-- Lean & QMS Consulting Platform - Database Schema
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;



-- ------------------------------------------------------------
-- users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_name  VARCHAR(255) NOT NULL,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','client') NOT NULL DEFAULT 'client',
    is_active     BOOLEAN NOT NULL DEFAULT TRUE,
    last_login    TIMESTAMP NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_role (role),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- categories
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name ENUM('Lean Engineering','QMS Integration') NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (name) VALUES ('Lean Engineering'), ('QMS Integration');

-- ------------------------------------------------------------
-- forms
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS forms (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    doc_id      VARCHAR(50) NOT NULL,
    revision    INT UNSIGNED NOT NULL DEFAULT 1,
    title       VARCHAR(255) NOT NULL,
    philosophy  TEXT,
    instructions TEXT,
    is_active   BOOLEAN NOT NULL DEFAULT TRUE,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category_id),
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- form_fields
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS form_fields (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    form_id             INT UNSIGNED NOT NULL,
    section_name        VARCHAR(255) NOT NULL DEFAULT '',
    checkpoint_question TEXT NOT NULL,
    input_type          ENUM('text','textarea','number','date','datetime-local','email','select','checkbox','radio','status_grid') NOT NULL DEFAULT 'text',
    options_json        JSON,
    is_required         BOOLEAN NOT NULL DEFAULT FALSE,
    field_order         INT UNSIGNED NOT NULL DEFAULT 0,
    INDEX idx_form (form_id),
    FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- projects
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS projects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    start_date DATE,
    end_date DATE,
    status ENUM('active','completed','on_hold') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_client (client_id),
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- client_form_assignments
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS client_form_assignments (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id   INT UNSIGNED NOT NULL,
    project_id  INT UNSIGNED DEFAULT NULL,
    form_id     INT UNSIGNED NOT NULL,
    assigned_by INT UNSIGNED NOT NULL,
    is_visible_to_client BOOLEAN NOT NULL DEFAULT TRUE,
    due_date    DATE,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_client (client_id),
    INDEX idx_project (project_id),
    INDEX idx_form (form_id),
    FOREIGN KEY (client_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (form_id)     REFERENCES forms(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- submission_photos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS submission_photos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    submission_id INT UNSIGNED NOT NULL,
    field_id INT UNSIGNED DEFAULT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255),
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (submission_id) REFERENCES audit_submissions(id) ON DELETE CASCADE,
    FOREIGN KEY (field_id) REFERENCES form_fields(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- audit_submissions
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_submissions (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assignment_id     INT UNSIGNED NOT NULL,
    location          VARCHAR(255),
    leader_name       VARCHAR(255),
    participants      TEXT,
    focus_area        VARCHAR(255),
    ref_data          VARCHAR(255),
    executive_summary TEXT,
    is_visible_to_client BOOLEAN NOT NULL DEFAULT TRUE,
    time_spent        INT UNSIGNED NOT NULL DEFAULT 0,
    status            ENUM('draft','submitted') NOT NULL DEFAULT 'draft',
    submission_date   TIMESTAMP NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_assignment (assignment_id),
    FOREIGN KEY (assignment_id) REFERENCES client_form_assignments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- audit_results
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_results (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    submission_id   INT UNSIGNED NOT NULL,
    field_id        INT UNSIGNED NOT NULL,
    selected_status VARCHAR(50),
    findings_notes  TEXT,
    text_response   TEXT,
    INDEX idx_submission (submission_id),
    INDEX idx_field (field_id),
    FOREIGN KEY (submission_id) REFERENCES audit_submissions(id) ON DELETE CASCADE,
    FOREIGN KEY (field_id)      REFERENCES form_fields(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- action_plans
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS action_plans (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    submission_id     INT UNSIGNED NOT NULL,
    finding           TEXT,
    corrective_action TEXT,
    owner             VARCHAR(255),
    due_date          DATE,
    status            ENUM('open','in_progress','closed') NOT NULL DEFAULT 'open',
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_submission (submission_id),
    FOREIGN KEY (submission_id) REFERENCES audit_submissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Seed: default admin user (password: Admin@123)
-- ------------------------------------------------------------
INSERT IGNORE INTO users (company_name, email, password_hash, role, is_active)
VALUES (
    'Consulting Firm HQ',
    'admin@lean-qms.com',
    '$2y$10$IgvvP98ZMgrFvOFamRFjzOJ21y91TXDxjFXznPtICtf9kWcG6Bwh6',
    'admin',
    TRUE
);