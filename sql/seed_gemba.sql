-- Insert the Gemba Walk form
INSERT INTO forms (category_id, doc_id, revision, title, philosophy, instructions)
VALUES (
    (SELECT id FROM categories WHERE name = 'Lean Engineering'),
    'LE-101',
    1,
    'Gemba Walk Record & Observation Form',
    'NOT a punitive audit—it is a collaborative, fact‑finding mission to observe real conditions and drive continuous improvement.',
    'Complete this form during your Gemba walk. Record observations, engage with operators, and capture action items.'
);

SET @form_id = LAST_INSERT_ID();

-- Insert sections and fields
INSERT INTO form_fields (form_id, section_name, checkpoint_question, input_type, options_json, is_required, field_order) VALUES
-- Metadata (we treat as regular fields, but the UI will show them separately)
(@form_id, 'Metadata', 'Location', 'text', NULL, 1, 1),
(@form_id, 'Metadata', 'Date/Time', 'datetime-local', NULL, 1, 2),
(@form_id, 'Metadata', 'Walk Leader', 'text', NULL, 1, 3),
(@form_id, 'Metadata', 'Participants', 'text', NULL, 0, 4),
(@form_id, 'Metadata', 'Walk Focus', 'text', NULL, 0, 5),
(@form_id, 'Metadata', 'Ref Data/Issues', 'textarea', NULL, 0, 6),

-- Status grid questions (input_type = 'status_grid')
(@form_id, 'Observations', 'Safety compliance', 'status_grid', NULL, 1, 10),
(@form_id, 'Observations', 'Standard work adherence', 'status_grid', NULL, 1, 11),
(@form_id, 'Observations', 'Process flow bottlenecks', 'status_grid', NULL, 1, 12),
(@form_id, 'Observations', '7 Wastes – Motion', 'status_grid', NULL, 0, 13),
(@form_id, 'Observations', '7 Wastes – Defect', 'status_grid', NULL, 0, 14),
(@form_id, 'Observations', '5S organization', 'status_grid', NULL, 1, 15),
(@form_id, 'Observations', 'Employee engagement ideas', 'status_grid', NULL, 0, 16),
(@form_id, 'Observations', 'Equipment maintenance logs', 'status_grid', NULL, 0, 17),
(@form_id, 'Observations', 'Quality tracking', 'status_grid', NULL, 1, 18),

-- Qualitative interview fields (text areas)
(@form_id, 'Interviews', 'Operator interview – question 1', 'textarea', NULL, 0, 20),
(@form_id, 'Interviews', 'Operator interview – question 2', 'textarea', NULL, 0, 21),
(@form_id, 'Interviews', 'Operator interview – question 3', 'textarea', NULL, 0, 22);