SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. TABLES
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name ENUM('Lean Engineering','QMS Integration') NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS forms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    doc_id VARCHAR(50) NOT NULL,
    revision INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    philosophy TEXT,
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS form_fields (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    form_id INT UNSIGNED NOT NULL,
    section_name VARCHAR(100) NOT NULL,
    checkpoint_question VARCHAR(255) NOT NULL,
    input_type VARCHAR(50) NOT NULL,
    options_json JSON,
    is_required BOOLEAN DEFAULT TRUE,
    field_order INT NOT NULL,
    FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE
);

-- (Optional – only if you plan to capture walks later)
CREATE TABLE IF NOT EXISTS walk_instances (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    form_id INT UNSIGNED NOT NULL,
    location VARCHAR(255),
    date_time DATETIME,
    walk_leader VARCHAR(100),
    participants TEXT,
    walk_focus VARCHAR(255),
    ref_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS walk_responses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    instance_id INT UNSIGNED NOT NULL,
    field_id INT UNSIGNED NOT NULL,
    response_value TEXT,
    FOREIGN KEY (instance_id) REFERENCES walk_instances(id) ON DELETE CASCADE,
    FOREIGN KEY (field_id) REFERENCES form_fields(id) ON DELETE CASCADE,
    UNIQUE KEY (instance_id, field_id)
);

-- ------------------------------------------------------------
-- 2. INSERT THE FORM TEMPLATE (NO SAMPLE DATA)
-- ------------------------------------------------------------

INSERT IGNORE INTO categories (name)
VALUES ('Lean Engineering');

SELECT id INTO @category_id FROM categories WHERE name = 'Lean Engineering' LIMIT 1;

INSERT INTO forms (category_id, doc_id, revision, title, philosophy, instructions)
VALUES (
    @category_id,
    'LE-101',
    1,
    'Gemba Walk Record & Observation Form',
    'NOT a punitive audit—it is a collaborative, fact‑finding mission to observe real conditions and drive continuous improvement.',
    'Complete this form during your Gemba walk. Record observations, engage with operators, and capture action items.'
);

SET @form_id = LAST_INSERT_ID();

INSERT INTO form_fields (form_id, section_name, checkpoint_question, input_type, options_json, is_required, field_order) VALUES
-- Metadata
(@form_id, 'Metadata', 'Location', 'text', NULL, 1, 1),
(@form_id, 'Metadata', 'Date/Time', 'datetime-local', NULL, 1, 2),
(@form_id, 'Metadata', 'Walk Leader', 'text', NULL, 1, 3),
(@form_id, 'Metadata', 'Participants', 'text', NULL, 0, 4),
(@form_id, 'Metadata', 'Walk Focus', 'text', NULL, 0, 5),
(@form_id, 'Metadata', 'Ref Data/Issues', 'textarea', NULL, 0, 6),

-- Observations (status grid)
(@form_id, 'Observations', 'Safety compliance', 'status_grid', '["PASSED","WARNING","FAILED","PARTIAL","IDEA"]', 1, 10),
(@form_id, 'Observations', 'Standard work adherence', 'status_grid', '["PASSED","WARNING","FAILED","PARTIAL","IDEA"]', 1, 11),
(@form_id, 'Observations', 'Process flow bottlenecks', 'status_grid', '["PASSED","WARNING","FAILED","PARTIAL","IDEA"]', 1, 12),
(@form_id, 'Observations', '7 Wastes – Motion', 'status_grid', '["PASSED","WARNING","FAILED","PARTIAL","IDEA"]', 0, 13),
(@form_id, 'Observations', '7 Wastes – Defect', 'status_grid', '["PASSED","WARNING","FAILED","PARTIAL","IDEA"]', 0, 14),
(@form_id, 'Observations', '5S organization', 'status_grid', '["PASSED","WARNING","FAILED","PARTIAL","IDEA"]', 1, 15),
(@form_id, 'Observations', 'Employee engagement ideas', 'status_grid', '["PASSED","WARNING","FAILED","PARTIAL","IDEA"]', 0, 16),
(@form_id, 'Observations', 'Equipment maintenance logs', 'status_grid', '["PASSED","WARNING","FAILED","PARTIAL","IDEA"]', 0, 17),
(@form_id, 'Observations', 'Quality tracking', 'status_grid', '["PASSED","WARNING","FAILED","PARTIAL","IDEA"]', 1, 18),

-- Interview questions (free text)
(@form_id, 'Interviews', 'Operator interview – question 1', 'textarea', NULL, 0, 20),
(@form_id, 'Interviews', 'Operator interview – question 2', 'textarea', NULL, 0, 21),
(@form_id, 'Interviews', 'Operator interview – question 3', 'textarea', NULL, 0, 22);

SET FOREIGN_KEY_CHECKS = 1;
