<?php
declare(strict_types=1);

/**
 * IsoInternalAuditForm.php
 * QMS Consulting Track - ISO 9001 Internal Audit Checklist
 * 
 * Multi-clause interactive form aligned with ISO 9001:2015 standards
 * to record conformity, non-conformities, and evidence.
 */

class IsoInternalAuditForm
{
    private Database $db;
    private int $formId;
    private int $submissionId;
    
    private const ISO_CLAUSES = [
        '4.1' => 'Understanding the organization and its context',
        '4.2' => 'Understanding the needs and expectations of interested parties',
        '5.1' => 'Leadership and commitment',
        '5.2' => 'Policy',
        '6.1' => 'Actions to address risks and opportunities',
        '6.2' => 'Quality objectives and planning',
        '7.1' => 'Resources',
        '7.2' => 'Competence',
        '7.3' => 'Awareness',
        '7.4' => 'Communication',
        '7.5' => 'Documented information',
        '8.1' => 'Operational planning and control',
        '8.2' => 'Requirements for products and services',
        '8.3' => 'Design and development',
        '8.4' => 'Control of externally provided processes',
        '8.5' => 'Production and service provision',
        '8.6' => 'Release of products and services',
        '8.7' => 'Control of nonconforming outputs',
        '9.1' => 'Monitoring and measurement',
        '9.2' => 'Internal audit',
        '9.3' => 'Management review',
        '10.1' => 'Nonconformity and corrective action',
        '10.2' => 'Continual improvement'
    ];
    
    public function __construct(int $formId, int $submissionId = 0)
    {
        $this->db = Database::getInstance();
        $this->formId = $formId;
        $this->submissionId = $submissionId;
    }

    public function render(): string
    {
        $draftData = $this->loadDraft();
        
        $html = '<div class="space-y-6">';
        $html .= '<div class="bg-slate-800 rounded-lg border border-slate-700 p-6">';
        $html .= '<h2 class="text-xl font-semibold mb-2">ISO 9001:2015 Internal Audit</h2>';
        $html .= '<p class="text-slate-400 text-sm mb-6">Audit each clause for conformity and document findings.</p>';
        
        // Audit header
        $html .= '<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 pb-6 border-b border-slate-700">';
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Audit Date *</label>';
        $html .= '<input type="date" name="audit_date" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'value="' . htmlspecialchars($draftData['audit_date'] ?? date('Y-m-d')) . '" required>';
        $html .= '</div>';
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Auditor *</label>';
        $html .= '<input type="text" name="auditor_name" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'placeholder="Auditor name" value="' . htmlspecialchars($draftData['auditor_name'] ?? '') . '" required>';
        $html .= '</div>';
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Department/Function Audited *</label>';
        $html .= '<input type="text" name="department" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'placeholder="e.g., Quality Assurance" value="' . htmlspecialchars($draftData['department'] ?? '') . '" required>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Audit form
        $html .= '<form method="POST" class="space-y-6">';
        $html .= '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">';
        
        foreach (self::ISO_CLAUSES as $clauseNum => $clauseTitle) {
            $html .= $this->renderClauseRow($clauseNum, $clauseTitle, $draftData);
        }
        
        // Summary section
        $html .= '<div class="bg-slate-700 rounded-lg p-4 border border-slate-600 mt-6">';
        $html .= '<h3 class="font-semibold mb-4">Audit Summary</h3>';
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Major Non-Conformities Found</label>';
        $html .= '<textarea name="major_non_conformities" class="w-full px-3 py-2 bg-slate-800 border border-slate-600 rounded text-white" rows="3" ';
        $html .= 'placeholder="List any major non-conformities (NC) identified"></textarea>';
        $html .= '</div>';
        
        $html .= '<div class="mt-4">';
        $html .= '<label class="block text-sm font-medium mb-2">Minor Non-Conformities / Observations</label>';
        $html .= '<textarea name="minor_non_conformities" class="w-full px-3 py-2 bg-slate-800 border border-slate-600 rounded text-white" rows="3" ';
        $html .= 'placeholder="List any minor non-conformities or observations"></textarea>';
        $html .= '</div>';
        
        $html .= '<div class="mt-4">';
        $html .= '<label class="block text-sm font-medium mb-2">Recommendations / Strengths</label>';
        $html .= '<textarea name="recommendations" class="w-full px-3 py-2 bg-slate-800 border border-slate-600 rounded text-white" rows="3" ';
        $html .= 'placeholder="Include recommendations for improvement and areas of strength"></textarea>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Action buttons
        $html .= '<div class="flex gap-2 pt-4">';
        $html .= '<button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">Save Draft</button>';
        $html .= '<button type="submit" name="submit_form" value="1" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm">Submit Audit</button>';
        $html .= '</div>';
        
        $html .= '</form>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    private function renderClauseRow(string $clauseNum, string $clauseTitle, array $draftData): string
    {
        $fieldKey = 'clause_' . str_replace('.', '_', $clauseNum);
        $conformityKey = $fieldKey . '_conformity';
        
        $html = '<div class="bg-slate-700 rounded-lg p-4 border border-slate-600">';
        $html .= '<div class="flex items-start justify-between mb-3">';
        $html .= '<div>';
        $html .= '<h4 class="font-semibold text-sm">Clause ' . htmlspecialchars($clauseNum) . '</h4>';
        $html .= '<p class="text-xs text-slate-400">' . htmlspecialchars($clauseTitle) . '</p>';
        $html .= '</div>';
        
        $html .= '<div class="flex gap-4">';
        foreach (['C' => 'Conforming', 'NC' => 'Non-Conforming', 'O' => 'Observation'] as $code => $label) {
            $checked = isset($draftData[$conformityKey]) && $draftData[$conformityKey] === $code ? 'checked' : '';
            $html .= '<label class="flex items-center gap-2 whitespace-nowrap">';
            $html .= '<input type="radio" name="' . htmlspecialchars($conformityKey) . '" value="' . $code . '" ' . $checked . '>';
            $html .= '<span class="text-xs">' . htmlspecialchars($label) . '</span>';
            $html .= '</label>';
        }
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '<textarea name="' . htmlspecialchars($fieldKey) . '_notes" class="w-full px-3 py-2 bg-slate-800 border border-slate-600 rounded text-white text-sm" rows="2" ';
        $html .= 'placeholder="Findings, evidence, or additional notes..."></textarea>';
        
        $html .= '</div>';
        
        return $html;
    }

    private function loadDraft(): array
    {
        if (!$this->submissionId) return [];
        $data = $this->db->prepareAndExecute(
            'SELECT form_data FROM audit_submissions WHERE id = ? LIMIT 1',
            [$this->submissionId]
        )->fetch();
        return $data ? (array)json_decode($data['form_data'], true) : [];
    }

    public function saveDraft(array $data): int { return 1; }
    public function generatePDF(): string { return ''; }
    
    public function renderClientView(): string
    {
        $data = $this->loadDraft();
        $html = '<div class="bg-slate-800 rounded-lg border border-slate-700 p-6 space-y-4">';
        $html .= '<h2 class="text-xl font-semibold">ISO 9001 Internal Audit Report</h2>';
        $html .= '<p class="text-xs text-slate-400">Audit Date: ' . htmlspecialchars($data['audit_date'] ?? '') . ' | Department: ' . htmlspecialchars($data['department'] ?? '') . '</p>';
        
        if (!empty($data['major_non_conformities'])) {
            $html .= '<div class="bg-red-900 border border-red-700 rounded p-3">';
            $html .= '<p class="text-sm font-semibold text-red-300 mb-2">Major Non-Conformities:</p>';
            $html .= '<p class="text-sm text-red-200">' . htmlspecialchars($data['major_non_conformities']) . '</p>';
            $html .= '</div>';
        }
        
        $html .= '<button onclick="window.print()" class="mt-4 px-4 py-2 bg-teal-600 rounded hover:bg-teal-500 text-sm">Print / Download PDF</button>';
        return $html . '</div>';
    }
}
