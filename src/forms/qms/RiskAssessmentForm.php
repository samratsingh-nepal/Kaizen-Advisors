<?php
declare(strict_types=1);

/**
 * RiskAssessmentForm.php
 * QMS Consulting Track - Risk Assessment Register (FMEA-style)
 * 
 * Grid/form input calculating Risk Priority Numbers (RPN) based on 
 * Severity × Occurrence × Detection
 */

class RiskAssessmentForm
{
    private Database $db;
    private int $formId;
    private int $submissionId;
    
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
        $html .= '<h2 class="text-xl font-semibold mb-2">Risk Assessment Register (FMEA-Style)</h2>';
        $html .= '<p class="text-slate-400 text-sm mb-4">Identify process risks and calculate Risk Priority Numbers (RPN).</p>';
        
        // Header info
        $html .= '<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 pb-6 border-b border-slate-700">';
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Process/Function *</label>';
        $html .= '<input type="text" name="process_name" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'placeholder="e.g., Order Processing" value="' . htmlspecialchars($draftData['process_name'] ?? '') . '" required>';
        $html .= '</div>';
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Assessment Date *</label>';
        $html .= '<input type="date" name="assessment_date" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'value="' . htmlspecialchars($draftData['assessment_date'] ?? date('Y-m-d')) . '" required>';
        $html .= '</div>';
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Assessed By</label>';
        $html .= '<input type="text" name="assessed_by" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" ';
        $html .= 'placeholder="Name(s)" value="' . htmlspecialchars($draftData['assessed_by'] ?? '') . '">';
        $html .= '</div>';
        $html .= '</div>';
        
        // Scoring guide
        $html .= '<div class="bg-slate-700 rounded p-4 mb-6 text-xs text-slate-300 space-y-1">';
        $html .= '<p><strong>Scoring Guide (1-5 scale):</strong></p>';
        $html .= '<p><strong>Severity:</strong> 1=Minimal impact → 5=Severe/Safety critical</p>';
        $html .= '<p><strong>Occurrence:</strong> 1=Remote/rare → 5=High/frequent</p>';
        $html .= '<p><strong>Detection:</strong> 1=Easily detected → 5=Difficult/not detected</p>';
        $html .= '<p><strong>RPN = Severity × Occurrence × Detection (Max 125)</strong></p>';
        $html .= '</div>';
        
        // Risk assessment table
        $html .= '<form method="POST">';
        $html .= '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">';
        
        $html .= '<div class="overflow-x-auto mb-6">';
        $html .= '<table class="w-full text-xs border-collapse">';
        $html .= '<thead class="bg-slate-700">';
        $html .= '<tr class="border border-slate-600">';
        $html .= '<th class="p-2 text-left">Risk #</th>';
        $html .= '<th class="p-2 text-left">Potential Failure Mode</th>';
        $html .= '<th class="p-2 text-center">Severity</th>';
        $html .= '<th class="p-2 text-center">Occurrence</th>';
        $html .= '<th class="p-2 text-center">Detection</th>';
        $html .= '<th class="p-2 text-center font-bold">RPN</th>';
        $html .= '<th class="p-2 text-left">Mitigation/Control</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';
        
        // Create 10 editable rows
        for ($i = 1; $i <= 10; $i++) {
            $rowKey = 'risk_' . $i;
            $severity = $draftData[$rowKey . '_severity'] ?? '';
            $occurrence = $draftData[$rowKey . '_occurrence'] ?? '';
            $detection = $draftData[$rowKey . '_detection'] ?? '';
            $rpn = ($severity && $occurrence && $detection) ? ($severity * $occurrence * $detection) : '';
            
            $html .= '<tr class="border border-slate-700 bg-slate-800 hover:bg-slate-750">';
            $html .= '<td class="p-2">' . $i . '</td>';
            $html .= '<td class="p-2"><input type="text" name="' . $rowKey . '_failure_mode" class="w-full px-2 py-1 bg-slate-700 rounded text-white text-xs" placeholder="Describe failure mode" value="' . htmlspecialchars($draftData[$rowKey . '_failure_mode'] ?? '') . '"></td>';
            
            // Severity
            $html .= '<td class="p-2 text-center"><select name="' . $rowKey . '_severity" class="w-12 px-1 py-1 bg-slate-700 rounded text-white text-xs risk-score">';
            $html .= '<option value="">-</option>';
            for ($s = 1; $s <= 5; $s++) $html .= '<option ' . ($severity == $s ? 'selected' : '') . '>' . $s . '</option>';
            $html .= '</select></td>';
            
            // Occurrence
            $html .= '<td class="p-2 text-center"><select name="' . $rowKey . '_occurrence" class="w-12 px-1 py-1 bg-slate-700 rounded text-white text-xs risk-score">';
            $html .= '<option value="">-</option>';
            for ($o = 1; $o <= 5; $o++) $html .= '<option ' . ($occurrence == $o ? 'selected' : '') . '>' . $o . '</option>';
            $html .= '</select></td>';
            
            // Detection
            $html .= '<td class="p-2 text-center"><select name="' . $rowKey . '_detection" class="w-12 px-1 py-1 bg-slate-700 rounded text-white text-xs risk-score">';
            $html .= '<option value="">-</option>';
            for ($d = 1; $d <= 5; $d++) $html .= '<option ' . ($detection == $d ? 'selected' : '') . '>' . $d . '</option>';
            $html .= '</select></td>';
            
            // RPN
            $riskLevel = '';
            if ($rpn >= 75) $riskLevel = 'bg-red-900 text-red-300 font-bold';
            elseif ($rpn >= 40) $riskLevel = 'bg-amber-900 text-amber-300';
            elseif ($rpn > 0) $riskLevel = 'bg-teal-900 text-teal-300';
            
            $html .= '<td class="p-2 text-center ' . $riskLevel . '">' . ($rpn ?: '-') . '</td>';
            $html .= '<td class="p-2"><input type="text" name="' . $rowKey . '_mitigation" class="w-full px-2 py-1 bg-slate-700 rounded text-white text-xs" placeholder="Control or mitigation" value="' . htmlspecialchars($draftData[$rowKey . '_mitigation'] ?? '') . '"></td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';
        
        // Summary section
        $html .= '<div class="bg-slate-700 rounded-lg p-4 mb-6 space-y-3">';
        $html .= '<h3 class="font-semibold text-sm">Risk Summary</h3>';
        $html .= '<div class="grid grid-cols-3 gap-4 text-xs">';
        $html .= '<div class="bg-red-900 p-2 rounded text-red-200"><strong>High Risk (RPN ≥ 75):</strong> <br>Requires immediate action</div>';
        $html .= '<div class="bg-amber-900 p-2 rounded text-amber-200"><strong>Medium Risk (40-74):</strong> <br>Plan mitigation</div>';
        $html .= '<div class="bg-teal-900 p-2 rounded text-teal-200"><strong>Low Risk (1-39):</strong> <br>Monitor</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Comments
        $html .= '<div>';
        $html .= '<label class="block text-sm font-medium mb-2">Overall Assessment Comments</label>';
        $html .= '<textarea name="assessment_comments" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3" ';
        $html .= 'placeholder="Summary of key risks and recommended actions"></textarea>';
        $html .= '</div>';
        
        // Action buttons
        $html .= '<div class="flex gap-2 pt-4 border-t border-slate-600">';
        $html .= '<button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">Save Draft</button>';
        $html .= '<button type="submit" name="submit_form" value="1" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm">Submit Assessment</button>';
        $html .= '</div>';
        
        $html .= '</form>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    private function loadDraft(): array
    {
        if (!$this->submissionId) return [];
        $data = $this->db->prepareAndExecute('SELECT form_data FROM audit_submissions WHERE id = ? LIMIT 1', [$this->submissionId])->fetch();
        return $data ? (array)json_decode($data['form_data'], true) : [];
    }

    public function saveDraft(array $data): int { return 1; }
    public function generatePDF(): string { return ''; }
    
    public function renderClientView(): string
    {
        $data = $this->loadDraft();
        $html = '<div class="bg-slate-800 rounded-lg border border-slate-700 p-6 space-y-4">';
        $html .= '<h2 class="text-xl font-semibold">Risk Assessment - ' . htmlspecialchars($data['process_name'] ?? 'Submitted') . '</h2>';
        $html .= '<p class="text-xs text-slate-400">Date: ' . htmlspecialchars($data['assessment_date'] ?? '') . '</p>';
        $html .= '<button onclick="window.print()" class="mt-4 px-4 py-2 bg-teal-600 rounded hover:bg-teal-500 text-sm">Print / Download PDF</button>';
        return $html . '</div>';
    }
}
