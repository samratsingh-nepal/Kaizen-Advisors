<?php
declare(strict_types=1);

class ConsultantHelper
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getProjectHealthForClient(int $clientId): array
    {
        return $this->db->prepareAndExecute(
            'SELECT p.id, p.title, p.status,
                    COUNT(DISTINCT cfa.id) AS assignments,
                    COUNT(DISTINCT s.id) AS submitted_assignments,
                    SUM(CASE WHEN s.status = ? THEN 1 ELSE 0 END) AS submitted_count,
                    SUM(CASE WHEN r.selected_status = ? THEN 1 ELSE 0 END) AS failed_count,
                    SUM(CASE WHEN s.status = ? AND s.is_visible_to_client = 1 THEN 1 ELSE 0 END) AS visible_submissions
             FROM projects p
             JOIN client_form_assignments cfa ON cfa.project_id = p.id
             LEFT JOIN audit_submissions s ON s.assignment_id = cfa.id
             LEFT JOIN audit_results r ON r.submission_id = s.id
             WHERE p.client_id = ?
             GROUP BY p.id
             ORDER BY p.status = ? DESC, p.created_at DESC',
            ['submitted', 'FAILED', 'submitted', $clientId, 'active']
        )->fetchAll();
    }
}
