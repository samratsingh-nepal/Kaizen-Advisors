<?php
declare(strict_types=1);

class AssignmentManager
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function assign(int $clientId, int $formId, int $adminId, ?string $dueDate = null): int
    {
        $this->db->prepareAndExecute(
            'INSERT INTO client_form_assignments (client_id, form_id, assigned_by, due_date) VALUES (?,?,?,?)',
            [$clientId, $formId, $adminId, $dueDate]
        );
        return (int)$this->db->lastInsertId();
    }

    public function unassign(int $assignmentId): void
    {
        $this->db->prepareAndExecute('DELETE FROM client_form_assignments WHERE id=?', [$assignmentId]);
    }

    public function getForClient(int $clientId): array
    {
        return $this->db->prepareAndExecute(
            'SELECT cfa.id AS assignment_id, cfa.due_date, cfa.assigned_at, cfa.project_id,
                    p.title AS project_title, f.title AS form_title, f.doc_id, f.id AS form_id, c.name AS category,
                    s.id AS submission_id, s.status AS submission_status
             FROM client_form_assignments cfa
             LEFT JOIN projects p ON p.id = cfa.project_id
             JOIN forms f ON f.id = cfa.form_id
             JOIN categories c ON c.id = f.category_id
             LEFT JOIN audit_submissions s ON s.assignment_id = cfa.id
             WHERE cfa.client_id = ?
             ORDER BY cfa.due_date ASC, cfa.assigned_at DESC',
            [$clientId]
        )->fetchAll();
    }

    public function getAll(): array
    {
        return $this->db->prepareAndExecute(
            'SELECT cfa.id AS assignment_id, cfa.due_date, cfa.assigned_at,
                    u.company_name, u.email, f.title AS form_title, f.doc_id,
                    s.status AS submission_status
             FROM client_form_assignments cfa
             JOIN users u ON u.id = cfa.client_id
             JOIN forms f ON f.id = cfa.form_id
             LEFT JOIN audit_submissions s ON s.assignment_id = cfa.id
             ORDER BY cfa.due_date ASC'
        )->fetchAll();
    }

    public function hasSubmission(int $assignmentId): bool
    {
        return (bool)$this->db->prepareAndExecute(
            'SELECT id FROM audit_submissions WHERE assignment_id=? LIMIT 1',
            [$assignmentId]
        )->fetch();
    }

    public function isSubmitted(int $assignmentId): bool
    {
        return (bool)$this->db->prepareAndExecute(
            "SELECT id FROM audit_submissions WHERE assignment_id=? AND status='submitted' LIMIT 1",
            [$assignmentId]
        )->fetch();
    }

    public function get(int $assignmentId): ?array
    {
        return $this->db->prepareAndExecute(
            'SELECT cfa.*, f.title, f.doc_id, f.id AS form_id, f.philosophy, f.instructions,
                    c.name AS category_name, u.company_name, u.email
             FROM client_form_assignments cfa
             JOIN forms f ON f.id = cfa.form_id
             JOIN categories c ON c.id = f.category_id
             JOIN users u ON u.id = cfa.client_id
             WHERE cfa.id = ? LIMIT 1',
            [$assignmentId]
        )->fetch() ?: null;
    }

    public function getOverdue(int $limit = 10): array
    {
        return $this->db->prepareAndExecute(
            'SELECT cfa.id AS assignment_id, cfa.due_date, u.company_name, f.title AS form_title, f.doc_id,
                    COALESCE(s.status, \'not_started\') AS submission_status
             FROM client_form_assignments cfa
             JOIN users u ON u.id = cfa.client_id
             JOIN forms f ON f.id = cfa.form_id
             LEFT JOIN audit_submissions s ON s.assignment_id = cfa.id
             WHERE cfa.due_date < CURDATE() AND (s.id IS NULL OR s.status = \'draft\')
             ORDER BY cfa.due_date ASC LIMIT ?',
            [$limit]
        )->fetchAll();
    }
}