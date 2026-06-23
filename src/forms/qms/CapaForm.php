<?php
declare(strict_types=1);

/**
 * CapaForm.php
 * QMS Consulting Track - Corrective and Preventive Action (CAPA)
 * 
 * Document to track problem descriptions, root cause investigations, 
 * immediate corrections, and long-term preventive actions.
 */

class CapaForm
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
        $step = (int)($_GET['step'] ?? 1);
        $draftData = $this->loadDraft();
        
        $html = '<div class="space-y-6">';
        $html .= $this->renderProgressBar($step);
        
        switch ($step) {
            case 1: $html .= $this->renderStep1ProblemDescription($draftData); break;
            case 2: $html .= $this->renderStep2ImmediateCorrection($draftData); break;
            case 3: $html .= $this->renderStep3RootCauseAnalysis($draftData); break;
            case 4: $html .= $this->renderStep4PreventiveActions($draftData); break;
            case 5: $html .= $this->renderStep5Implementation($draftData); break;
            case 6: $html .= $this->renderStep6Verification($draftData); break;
        }
        
        $html .= $this->renderNavButtons($step);
        $html .= '</div>';
        return $html;
    }

    private function renderStep1ProblemDescription(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 1: Problem Description</h2>
            <p class="text-slate-400 mb-6">Define the problem/issue requiring corrective or preventive action.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="1">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">CAPA Type *</label>
                    <select name="capa_type" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" required>
                        <option value="">-- Select --</option>
                        <option value="corrective">Corrective Action (CA) - Addressing existing problem</option>
                        <option value="preventive">Preventive Action (PA) - Preventing potential problem</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Problem Title *</label>
                    <input type="text" name="problem_title" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="Concise problem statement" value="' . htmlspecialchars($data['problem_title'] ?? '') . '" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Detailed Problem Description *</label>
                    <textarea name="problem_description" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="4"
                        placeholder="What is the problem? When/where did it occur? Who was affected?" required></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Source of Issue (e.g., Audit, Customer Complaint, Internal Finding)</label>
                    <input type="text" name="issue_source" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="How was this issue identified?" value="' . htmlspecialchars($data['issue_source'] ?? '') . '">
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Severity Level *</label>
                    <select name="severity" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" required>
                        <option value="">-- Select --</option>
                        <option value="critical">Critical - Affects product quality/safety</option>
                        <option value="major">Major - Affects process efficiency or compliance</option>
                        <option value="minor">Minor - Minor impact, opportunity for improvement</option>
                    </select>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep2ImmediateCorrection(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 2: Immediate Correction</h2>
            <p class="text-slate-400 mb-6">Document any immediate actions taken to stop/contain the problem.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="2">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Was Immediate Action Taken?</label>
                    <select name="immediate_action_taken" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white">
                        <option value="no">No immediate action needed</option>
                        <option value="yes">Yes, immediate action taken</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Immediate Correction / Containment Action</label>
                    <textarea name="immediate_correction" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="What was done to stop/contain the problem immediately?"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Date Immediate Action Completed</label>
                    <input type="date" name="immediate_action_date" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        value="' . htmlspecialchars($data['immediate_action_date'] ?? '') . '">
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep3RootCauseAnalysis(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 3: Root Cause Analysis</h2>
            <p class="text-slate-400 mb-6">Perform thorough root cause analysis using 5 Whys or Fishbone diagram.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="3">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Root Cause Analysis Method *</label>
                    <select name="rca_method" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" required>
                        <option value="">-- Select --</option>
                        <option value="5whys">5 Whys</option>
                        <option value="fishbone">Fishbone (Ishikawa)</option>
                        <option value="fault_tree">Fault Tree Analysis</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Root Cause Analysis Findings *</label>
                    <textarea name="root_cause_analysis" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="4"
                        placeholder="Detailed root cause analysis - what is the underlying cause?" required></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Suspected Contributing Factors</label>
                    <textarea name="contributing_factors" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Other factors that may have contributed"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep4PreventiveActions(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 4: Preventive Actions</h2>
            <p class="text-slate-400 mb-6">Define actions to prevent recurrence or prevent potential occurrence.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="4">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Preventive Action 1 *</label>
                    <input type="text" name="action_1" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="Specific preventive action" required>
                    <textarea name="action_1_rationale" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white mt-2" rows="2"
                        placeholder="Why this action will prevent the problem"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Preventive Action 2</label>
                    <input type="text" name="action_2" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="Specific preventive action">
                    <textarea name="action_2_rationale" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white mt-2" rows="2"
                        placeholder="Why this action will prevent the problem"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep5Implementation(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 5: Implementation Plan</h2>
            <p class="text-slate-400 mb-6">Define who, what, when, and how for implementing the preventive actions.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="5">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Implementation Timeline *</label>
                    <input type="date" name="implementation_start" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        value="' . htmlspecialchars($data['implementation_start'] ?? '') . '" required>
                    <label class="block text-sm font-medium mt-2 mb-2">Target Completion Date</label>
                    <input type="date" name="implementation_end" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        value="' . htmlspecialchars($data['implementation_end'] ?? '') . '">
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Responsible Person(s) *</label>
                    <input type="text" name="responsible_person" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="Name(s) and department(s)" value="' . htmlspecialchars($data['responsible_person'] ?? '') . '" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Resources Required</label>
                    <textarea name="resources" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Budget, equipment, training, etc."></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep6Verification(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 6: Verification & Closure</h2>
            <p class="text-slate-400 mb-6">Verify effectiveness of preventive actions and close the CAPA.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="6">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Verification Method</label>
                    <textarea name="verification_method" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="How will we verify that preventive actions are effective?"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Verification Results</label>
                    <textarea name="verification_results" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Evidence that preventive actions are working"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Closure Date</label>
                    <input type="date" name="closure_date" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        value="' . htmlspecialchars($data['closure_date'] ?? date('Y-m-d')) . '">
                </div>
                
                <div class="flex gap-2">
                    <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                        Save Draft
                    </button>
                    <button type="submit" name="submit_form" value="1" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm">
                        Submit CAPA
                    </button>
                </div>
            </form>
        </div>';
    }

    private function renderProgressBar(int $step): string
    {
        $steps = ['Problem', 'Immediate Action', 'Root Cause', 'Preventive Actions', 'Implementation', 'Verification'];
        $html = '<div class="flex gap-2 mb-6 overflow-x-auto">';
        
        foreach ($steps as $i => $label) {
            $num = $i + 1;
            $isCurrent = $num == $step;
            $isComplete = $num < $step;
            $class = $isCurrent ? 'bg-teal-600' : ($isComplete ? 'bg-teal-900' : 'bg-slate-700');
            
            $html .= '<div class="flex items-center flex-shrink-0">';
            $html .= '<div class="' . $class . ' w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold">' . $num . '</div>';
            $html .= '<span class="text-xs ml-1 whitespace-nowrap">' . htmlspecialchars($label) . '</span>';
            $html .= '</div>';
        }
        
        return $html . '</div>';
    }

    private function renderNavButtons(int $step): string
    {
        $html = '<div class="flex gap-4 mt-6">';
        if ($step > 1) $html .= '<a href="?step=' . ($step - 1) . '" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600">← Previous</a>';
        if ($step < 6) $html .= '<a href="?step=' . ($step + 1) . '" class="px-4 py-2 bg-teal-600 rounded hover:bg-teal-500">Next →</a>';
        return $html . '</div>';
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
        $html .= '<h2 class="text-xl font-semibold">CAPA - ' . htmlspecialchars($data['problem_title'] ?? 'Submitted') . '</h2>';
        $html .= '<p class="text-xs text-slate-400">Type: ' . htmlspecialchars($data['capa_type'] ?? '') . ' | Severity: ' . htmlspecialchars($data['severity'] ?? '') . '</p>';
        $html .= '<button onclick="window.print()" class="mt-4 px-4 py-2 bg-teal-600 rounded hover:bg-teal-500 text-sm">Print / Download PDF</button>';
        return $html . '</div>';
    }
}
