<?php
declare(strict_types=1);

/**
 * FiveSAuditForm.php
 * Lean Consulting Track - 5S Audit Checklist
 * 
 * Interactive scoring form evaluating Sort, Set in Order, Shine, Standardize, and Sustain
 * with digital pass/fail or 1-5 metric inputs.
 */

class FiveSAuditForm
{
    private Database $db;
    private int $formId;
    private int $submissionId;
    
    private const CATEGORIES = ['Sort', 'Set in Order', 'Shine', 'Standardize', 'Sustain'];
    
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
        $html .= '<h2 class="text-xl font-semibold mb-2">5S Audit Checklist</h2>';
        $html .= '<p class="text-slate-400 text-sm mb-4">Evaluate each 5S category using the scoring scale below.</p>';
        
        $html .= '<div class="bg-slate-700 rounded p-4 mb-6 text-xs text-slate-300 space-y-1">';
        $html .= '<p><strong>Scoring:</strong></p>';
        $html .= '<p>1 = Poor: Category not implemented</p>';
        $html .= '<p>2 = Fair: Basic implementation, many gaps</p>';
        $html .= '<p>3 = Good: Solid implementation, minor gaps</p>';
        $html .= '<p>4 = Very Good: Well-implemented, continuous improvement underway</p>';
        $html .= '<p>5 = Excellent: Fully implemented, sustained excellence</p>';
        $html .= '</div>';
        
        $html .= '<form method="POST" class="space-y-6">';
        $html .= '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">';
        
        // Audit location
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Audit Location / Department *</label>';
        $html .= '<input type="text" name="audit_location" ';
        $html .= 'class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'placeholder="e.g., Production Floor - Line 2" ';
        $html .= 'value="' . htmlspecialchars($draftData['audit_location'] ?? '') . '" required>';
        $html .= '</div>';
        
        // Audit date
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Audit Date *</label>';
        $html .= '<input type="date" name="audit_date" ';
        $html .= 'class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'value="' . htmlspecialchars($draftData['audit_date'] ?? date('Y-m-d')) . '" required>';
        $html .= '</div>';
        
        // 5S categories with checkpoints
        foreach (self::CATEGORIES as $index => $category) {
            $html .= $this->renderCategory($category, $index + 1, $draftData);
        }
        
        // Overall comments
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Overall Comments & Observations</label>';
        $html .= '<textarea name="overall_comments" ';
        $html .= 'class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'rows="4" placeholder="Summary of findings, areas of strength, improvement opportunities"></textarea>';
        $html .= '</div>';
        
        // Auditor info
        $html .= '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Auditor Name *</label>';
        $html .= '<input type="text" name="auditor_name" ';
        $html .= 'class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'value="' . htmlspecialchars($draftData['auditor_name'] ?? '') . '" required>';
        $html .= '</div>';
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Auditor Title</label>';
        $html .= '<input type="text" name="auditor_title" ';
        $html .= 'class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'value="' . htmlspecialchars($draftData['auditor_title'] ?? '') . '">';
        $html .= '</div>';
        $html .= '</div>';
        
        // Action buttons
        $html .= '<div class="flex gap-2 pt-4 border-t border-slate-600">';
        $html .= '<button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">Save Draft</button>';
        $html .= '<button type="submit" name="submit_form" value="1" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm">Submit Audit</button>';
        $html .= '</div>';
        
        $html .= '</form>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    private function renderCategory(string $category, int $number, array $draftData): string
    {
        $checkpoints = $this->getCheckpoints($category);
        $fieldKey = 'category_' . strtolower(str_replace(' ', '_', $category));
        
        $html = '<div class="bg-slate-700 rounded-lg p-4 border border-slate-600">';
        $html .= '<div class="flex items-center justify-between mb-4">';
        $html .= '<h3 class="text-lg font-semibold">S' . $number . ': ' . htmlspecialchars($category) . '</h3>';
        $html .= '<div class="flex gap-1">';
        
        for ($i = 1; $i <= 5; $i++) {
            $checked = isset($draftData[$fieldKey]) && $draftData[$fieldKey] == $i ? 'checked' : '';
            $html .= '<label class="flex items-center gap-1 cursor-pointer">';
            $html .= '<input type="radio" name="' . htmlspecialchars($fieldKey) . '" value="' . $i . '" ' . $checked . '>';
            $html .= '<span class="text-xs">' . $i . '</span>';
            $html .= '</label>';
        }
        
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '<div class="space-y-2 text-sm">';
        foreach ($checkpoints as $checkpoint) {
            $cbKey = $fieldKey . '_checkpoint_' . sanitizeKey($checkpoint);
            $checked = isset($draftData[$cbKey]) && $draftData[$cbKey] ? 'checked' : '';
            
            $html .= '<div class="flex items-start gap-2">';
            $html .= '<input type="checkbox" id="' . htmlspecialchars($cbKey) . '" name="' . htmlspecialchars($cbKey) . '" value="1" ' . $checked . ' class="mt-1">';
            $html .= '<label for="' . htmlspecialchars($cbKey) . '" class="text-slate-300">' . htmlspecialchars($checkpoint) . '</label>';
            $html .= '</div>';
        }
        $html .= '</div>';
        
        $html .= '</div>';
        
        return $html;
    }

    private function getCheckpoints(string $category): array
    {
        $checkpoints = [
            'Sort' => [
                'Unnecessary items removed from work area',
                'Only required items present',
                'Obsolete equipment/materials disposed',
                'Adequate space in work area',
                'Aisles and walkways clear'
            ],
            'Set in Order' => [
                'Items stored in logical locations',
                'Frequently used items easily accessible',
                'Clear labeling on all storage locations',
                'Visual management systems in place',
                'Efficient layout for workflow'
            ],
            'Shine' => [
                'Work area is clean and organized',
                'Equipment is free of dirt/debris',
                'Floors are clean and dry',
                'Regular cleaning schedule posted',
                'Cleaning supplies readily available'
            ],
            'Standardize' => [
                'Standard procedures documented',
                'Visual standards displayed',
                'All staff trained on standards',
                'Audit checklists in place',
                'Corrective actions taken for deviations'
            ],
            'Sustain' => [
                'Daily 5S activities practiced',
                'Regular audits conducted (weekly/monthly)',
                'Staff accountability established',
                'Continuous improvement suggestions active',
                'Management support evident'
            ]
        ];
        
        return $checkpoints[$category] ?? [];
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
        $html .= '<h2 class="text-xl font-semibold">5S Audit - ' . htmlspecialchars($data['audit_location'] ?? 'Submitted') . '</h2>';
        $html .= '<p class="text-xs text-slate-400">Audit Date: ' . htmlspecialchars($data['audit_date'] ?? '') . '</p>';
        
        $html .= '<div class="grid grid-cols-5 gap-2 mt-4">';
        foreach (self::CATEGORIES as $category) {
            $fieldKey = 'category_' . strtolower(str_replace(' ', '_', $category));
            $score = $data[$fieldKey] ?? '-';
            $html .= '<div class="bg-slate-700 p-3 rounded text-center">';
            $html .= '<p class="text-xs text-slate-400">' . htmlspecialchars(substr($category, 0, 8)) . '</p>';
            $html .= '<p class="text-2xl font-bold text-teal-400">' . $score . '/5</p>';
            $html .= '</div>';
        }
        $html .= '</div>';
        
        $html .= '<button onclick="window.print()" class="mt-4 px-4 py-2 bg-teal-600 rounded hover:bg-teal-500 text-sm">Print / Download PDF</button>';
        $html .= '</div>';
        
        return $html;
    }
}

function sanitizeKey(string $str): string
{
    return strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $str));
}
