<?php
declare(strict_types=1);

class ReportGenerator
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Get full submission data for a report.
     */
    private function getSubmissionData(int $submissionId): ?array
    {
        $submission = $this->db->prepareAndExecute(
            'SELECT s.*, cfa.due_date, f.title AS form_title, f.doc_id, f.philosophy, f.revision,
                    c.name AS category_name, u.company_name, u.email
             FROM audit_submissions s
             JOIN client_form_assignments cfa ON cfa.id = s.assignment_id
             JOIN forms f ON f.id = cfa.form_id
             JOIN categories c ON c.id = f.category_id
             JOIN users u ON u.id = cfa.client_id
             WHERE s.id = ? LIMIT 1',
            [$submissionId]
        )->fetch();

        if (!$submission) return null;

        $results = $this->db->prepareAndExecute(
            'SELECT ar.*, ff.section_name, ff.checkpoint_question, ff.input_type
             FROM audit_results ar
             JOIN form_fields ff ON ff.id = ar.field_id
             WHERE ar.submission_id = ?
             ORDER BY ff.field_order ASC, ff.id ASC',
            [$submissionId]
        )->fetchAll();

        $actionPlans = $this->db->prepareAndExecute(
            'SELECT * FROM action_plans WHERE submission_id = ? ORDER BY id ASC',
            [$submissionId]
        )->fetchAll();

        return compact('submission', 'results', 'actionPlans');
    }

    /**
     * Output a CSV for download.
     */
    public function exportCsv(int $submissionId): void
    {
        $data = $this->getSubmissionData($submissionId);
        if (!$data) {
            http_response_code(404);
            echo 'Submission not found.';
            return;
        }

        $s  = $data['submission'];
        $filename = preg_replace('/[^a-z0-9_-]/i', '_', $s['form_title']) . '_' . $submissionId . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store');

        $output = fopen('php://output', 'w');

        // Metadata rows
        fputcsv($output, ['Audit Report']);
        fputcsv($output, ['Form', $s['form_title'] . ' (' . $s['doc_id'] . ' Rev.' . $s['revision'] . ')']);
        fputcsv($output, ['Organisation', $s['company_name']]);
        fputcsv($output, ['Location', $s['location']]);
        fputcsv($output, ['Leader', $s['leader_name']]);
        fputcsv($output, ['Participants', $s['participants']]);
        fputcsv($output, ['Focus Area', $s['focus_area']]);
        fputcsv($output, ['Reference Data', $s['ref_data']]);
        fputcsv($output, ['Status', strtoupper($s['status'])]);
        fputcsv($output, ['Submission Date', $s['submission_date'] ?? 'N/A']);
        fputcsv($output, []);

        // Executive summary
        fputcsv($output, ['Executive Summary']);
        fputcsv($output, [$s['executive_summary']]);
        fputcsv($output, []);

        // Field results header
        fputcsv($output, ['Section', 'Checkpoint / Question', 'Response / Status', 'Findings / Notes']);
        foreach ($data['results'] as $r) {
            $response = $r['text_response'] ?? $r['selected_status'] ?? '';
            fputcsv($output, [
                $r['section_name'],
                $r['checkpoint_question'],
                $response,
                $r['findings_notes'] ?? '',
            ]);
        }

        fputcsv($output, []);

        // Action plans
        fputcsv($output, ['Action Plans']);
        fputcsv($output, ['Finding', 'Corrective Action', 'Owner', 'Due Date', 'Status']);
        foreach ($data['actionPlans'] as $ap) {
            fputcsv($output, [
                $ap['finding'],
                $ap['corrective_action'],
                $ap['owner'],
                $ap['due_date'],
                strtoupper($ap['status']),
            ]);
        }

        fclose($output);
    }

    /**
     * Output a PDF for download.
     * Uses dompdf if available (install via composer), else serves styled HTML.
     */
    public function exportPdf(int $submissionId): void
    {
        $data = $this->getSubmissionData($submissionId);
        if (!$data) {
            http_response_code(404);
            echo 'Submission not found.';
            return;
        }

        $html = $this->buildReportHtml($data);

        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (file_exists($autoload)) {
            require_once $autoload;
            if (class_exists('Dompdf\Dompdf')) {
                $dompdf = new \Dompdf\Dompdf(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false]);
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                $s        = $data['submission'];
                $filename = preg_replace('/[^a-z0-9_-]/i', '_', $s['form_title']) . '_' . $submissionId . '.pdf';
                $dompdf->stream($filename, ['Attachment' => true]);
                return;
            }
        }

        // Fallback: serve as HTML
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
    }

    private function buildReportHtml(array $data): string
    {
        $s  = $data['submission'];
        $h  = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

        $rows = '';
        $currentSection = null;
        foreach ($data['results'] as $r) {
            if ($r['section_name'] !== $currentSection) {
                $currentSection = $r['section_name'];
                $rows .= '<tr style="background:#1e293b;"><td colspan="3" style="padding:6px 10px;font-weight:bold;color:#94a3b8;font-size:11px;text-transform:uppercase;letter-spacing:1px;">'
                    . $h($currentSection ?: 'General') . '</td></tr>';
            }
            $response = $h($r['text_response'] ?? $r['selected_status'] ?? '');
            $notes    = $h($r['findings_notes'] ?? '');
            $rows .= '<tr style="border-bottom:1px solid #334155;">
                <td style="padding:8px 10px;color:#cbd5e1;font-size:12px;">' . $h($r['checkpoint_question']) . '</td>
                <td style="padding:8px 10px;color:#e2e8f0;font-size:12px;">' . $response . '</td>
                <td style="padding:8px 10px;color:#94a3b8;font-size:11px;">' . $notes . '</td>
            </tr>';
        }

        $apRows = '';
        foreach ($data['actionPlans'] as $ap) {
            $statusColors = ['open' => '#ef4444', 'in_progress' => '#f59e0b', 'closed' => '#22c55e'];
            $color = $statusColors[$ap['status']] ?? '#94a3b8';
            $apRows .= '<tr style="border-bottom:1px solid #334155;">
                <td style="padding:8px 10px;color:#cbd5e1;font-size:12px;">' . $h($ap['finding']) . '</td>
                <td style="padding:8px 10px;color:#cbd5e1;font-size:12px;">' . $h($ap['corrective_action']) . '</td>
                <td style="padding:8px 10px;color:#cbd5e1;font-size:12px;">' . $h($ap['owner']) . '</td>
                <td style="padding:8px 10px;color:#cbd5e1;font-size:12px;">' . $h($ap['due_date']) . '</td>
                <td style="padding:6px 10px;"><span style="color:' . $color . ';font-weight:bold;font-size:11px;text-transform:uppercase;">' . $h($ap['status']) . '</span></td>
            </tr>';
        }

        return <<<HTML
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Audit Report – {$h($s['form_title'])}</title>
            <style>
                body { font-family: Arial, sans-serif; background:#0f172a; color:#e2e8f0; margin:0; padding:20px; }
                .header { background: linear-gradient(135deg, #0f4c75 0%, #0d7377 100%); padding:24px; border-radius:8px; margin-bottom:20px; }
                .header h1 { color:#fff; margin:0 0 4px; font-size:20px; }
                .header p { color:#94e4e8; margin:2px 0; font-size:12px; }
                .meta-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:20px; }
                .meta-item { background:#1e293b; padding:12px; border-radius:6px; }
                .meta-item label { color:#64748b; font-size:10px; text-transform:uppercase; letter-spacing:1px; display:block; margin-bottom:4px; }
                .meta-item span { color:#e2e8f0; font-size:13px; }
                .section-title { color:#94a3b8; font-size:12px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; margin:20px 0 8px; border-bottom:1px solid #334155; padding-bottom:6px; }
                table { width:100%; border-collapse:collapse; background:#1e293b; border-radius:6px; overflow:hidden; margin-bottom:20px; }
                th { background:#0f172a; color:#64748b; font-size:10px; text-transform:uppercase; letter-spacing:1px; padding:8px 10px; text-align:left; }
                .summary { background:#1e293b; padding:16px; border-radius:6px; margin-bottom:20px; color:#cbd5e1; font-size:13px; line-height:1.6; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>{$h($s['form_title'])} ({$h($s['doc_id'])} Rev.{$h($s['revision'])})</h1>
                <p>{$h($s['category_name'])} &nbsp;|&nbsp; {$h($s['company_name'])} &nbsp;|&nbsp; Status: <strong>{$h(strtoupper($s['status']))}</strong></p>
            </div>

            <div class="meta-grid">
                <div class="meta-item"><label>Location</label><span>{$h($s['location'])}</span></div>
                <div class="meta-item"><label>Audit Leader</label><span>{$h($s['leader_name'])}</span></div>
                <div class="meta-item"><label>Participants</label><span>{$h($s['participants'])}</span></div>
                <div class="meta-item"><label>Focus Area</label><span>{$h($s['focus_area'])}</span></div>
                <div class="meta-item"><label>Reference Data</label><span>{$h($s['ref_data'])}</span></div>
                <div class="meta-item"><label>Submission Date</label><span>{$h($s['submission_date'] ?? 'Draft')}</span></div>
            </div>

            <div class="section-title">Executive Summary</div>
            <div class="summary">{$h($s['executive_summary'])}</div>

            <div class="section-title">Audit Results</div>
            <table>
                <thead><tr>
                    <th style="width:45%">Checkpoint / Question</th>
                    <th style="width:25%">Response / Status</th>
                    <th style="width:30%">Findings / Notes</th>
                </tr></thead>
                <tbody>{$rows}</tbody>
            </table>

            <div class="section-title">Action Plans</div>
            <table>
                <thead><tr>
                    <th>Finding</th><th>Corrective Action</th><th>Owner</th><th>Due Date</th><th>Status</th>
                </tr></thead>
                <tbody>{$apRows}</tbody>
            </table>
        </body>
        </html>
        HTML;
    }
}