<?php
declare(strict_types=1);

class FormHandler
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Process a form submission (create or update draft/submit).
     * Returns ['success' => bool, 'submission_id' => int|null, 'errors' => string[]]
     */
    public function handle(array $post, int $assignmentId, int $userId): array
    {
        $errors = [];

        // --- Gather metadata ---
        $location         = $this->sanitizeStr($post['location'] ?? '');
        $leaderName       = $this->sanitizeStr($post['leader_name'] ?? '');
        $participants     = $this->sanitizeStr($post['participants'] ?? '');
        $focusArea        = $this->sanitizeStr($post['focus_area'] ?? '');
        $refData          = $this->sanitizeStr($post['ref_data'] ?? '');
        $execSummary      = $this->sanitizeStr($post['executive_summary'] ?? '');
        $submitAction     = $post['submit_action'] ?? 'draft'; // 'draft' or 'submit'
        $status           = ($submitAction === 'submit') ? 'submitted' : 'draft';
        $timeSpent        = isset($post['time_spent']) ? max(0, (int)$post['time_spent']) : 0;
        $isVisibleToClient = 1; // default to visible unless explicitly hidden later
        $existingSubId    = isset($post['submission_id']) ? (int)$post['submission_id'] : null;

        // Validate assignment belongs to user
        $assignment = $this->db->prepareAndExecute(
            'SELECT cfa.*, f.id AS form_id FROM client_form_assignments cfa
             JOIN forms f ON f.id = cfa.form_id
             WHERE cfa.id = ? AND cfa.client_id = ?',
            [$assignmentId, $userId]
        )->fetch();

        if (!$assignment) {
            return ['success' => false, 'submission_id' => null, 'errors' => ['Invalid assignment.']];
        }

        // Validate required fields if submitting
        if ($status === 'submitted') {
            $requiredFields = $this->db->prepareAndExecute(
                'SELECT id, checkpoint_question FROM form_fields WHERE form_id = ? AND is_required = 1',
                [$assignment['form_id']]
            )->fetchAll();

            foreach ($requiredFields as $rf) {
                $fid = $rf['id'];
                $fieldData = $post['fields'][$fid] ?? [];
                $hasValue = !empty($fieldData['text_response'])
                    || !empty($fieldData['selected_status'])
                    || !empty($fieldData['checkbox']);
                if (!$hasValue) {
                    $errors[] = 'Required: ' . htmlspecialchars($rf['checkpoint_question']);
                }
            }

            if (!empty($errors)) {
                return ['success' => false, 'submission_id' => $existingSubId, 'errors' => $errors];
            }
        }

        try {
            $this->db->beginTransaction();

            // --- Upsert audit_submission ---
            $subDate = ($status === 'submitted') ? date('Y-m-d H:i:s') : null;

            if ($existingSubId) {
                $this->db->prepareAndExecute(
                    'UPDATE audit_submissions SET
                        location=?, leader_name=?, participants=?, focus_area=?,
                        ref_data=?, executive_summary=?, is_visible_to_client=?, time_spent=?, status=?, submission_date=?
                     WHERE id=? AND assignment_id=?',
                    [
                        $location, $leaderName, $participants, $focusArea,
                        $refData, $execSummary, $isVisibleToClient, $timeSpent, $status, $subDate,
                        $existingSubId, $assignmentId
                    ]
                );
                $submissionId = $existingSubId;
            } else {
                $this->db->prepareAndExecute(
                    'INSERT INTO audit_submissions
                        (assignment_id, location, leader_name, participants, focus_area, ref_data, executive_summary, is_visible_to_client, time_spent, status, submission_date)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                    [
                        $assignmentId, $location, $leaderName, $participants,
                        $focusArea, $refData, $execSummary, $isVisibleToClient, $timeSpent, $status, $subDate
                    ]
                );
                $submissionId = (int)$this->db->lastInsertId();
            }

            // --- Save dynamic field responses ---
            $fields = $post['fields'] ?? [];
            foreach ($fields as $fieldId => $fieldData) {
                $fieldId = (int)$fieldId;

                // Normalize checkbox arrays to JSON string
                $textResponse = $fieldData['text_response'] ?? '';
                if (isset($fieldData['checkbox']) && is_array($fieldData['checkbox'])) {
                    $textResponse = json_encode(array_map([$this, 'sanitizeStr'], $fieldData['checkbox']));
                }

                $selectedStatus = $this->sanitizeStr($fieldData['selected_status'] ?? '');
                $findingsNotes  = $this->sanitizeStr($fieldData['findings_notes'] ?? '');
                $textResponse   = $this->sanitizeStr((string)$textResponse);

                // Upsert audit_results
                $existing = $this->db->prepareAndExecute(
                    'SELECT id FROM audit_results WHERE submission_id=? AND field_id=?',
                    [$submissionId, $fieldId]
                )->fetch();

                if ($existing) {
                    $this->db->prepareAndExecute(
                        'UPDATE audit_results SET selected_status=?, findings_notes=?, text_response=?
                         WHERE submission_id=? AND field_id=?',
                        [$selectedStatus, $findingsNotes, $textResponse, $submissionId, $fieldId]
                    );
                } else {
                    $this->db->prepareAndExecute(
                        'INSERT INTO audit_results (submission_id, field_id, selected_status, findings_notes, text_response)
                         VALUES (?,?,?,?,?)',
                        [$submissionId, $fieldId, $selectedStatus, $findingsNotes, $textResponse]
                    );
                }
            }

            // --- Save action plans ---
            $actionPlans = $post['action_plan'] ?? [];
            if (!empty($actionPlans) && is_array($actionPlans)) {
                // Delete existing action plans for this submission and re-insert
                $this->db->prepareAndExecute(
                    'DELETE FROM action_plans WHERE submission_id=?',
                    [$submissionId]
                );

                foreach ($actionPlans as $ap) {
                    if (!is_array($ap)) continue;
                    $finding    = $this->sanitizeStr($ap['finding'] ?? '');
                    $corrective = $this->sanitizeStr($ap['corrective_action'] ?? '');
                    $owner      = $this->sanitizeStr($ap['owner'] ?? '');
                    $dueDate    = $this->sanitizeDate($ap['due_date'] ?? '');
                    $apStatus   = in_array($ap['status'] ?? '', ['open','in_progress','closed'])
                                    ? $ap['status'] : 'open';

                    if (empty($finding) && empty($corrective)) continue; // skip blank rows

                    $this->db->prepareAndExecute(
                        'INSERT INTO action_plans (submission_id, finding, corrective_action, owner, due_date, status)
                         VALUES (?,?,?,?,?,?)',
                        [$submissionId, $finding, $corrective, $owner, $dueDate ?: null, $apStatus]
                    );
                }
            }

            $this->db->commit();

            return ['success' => true, 'submission_id' => $submissionId, 'errors' => []];

        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log('FormHandler error: ' . $e->getMessage());
            return ['success' => false, 'submission_id' => $existingSubId, 'errors' => ['A server error occurred. Please try again.']];
        }
    }

    private function sanitizeStr(string $val): string
    {
        return trim(strip_tags($val));
    }

    private function sanitizeDate(string $val): string
    {
        $val = trim($val);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
            return $val;
        }
        return '';
    }
}