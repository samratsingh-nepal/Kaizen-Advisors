<?php
declare(strict_types=1);

/**
 * A3ProblemSolvingForm.php
 * Lean Consulting Track - A3 Problem Solving
 * 
 * Interactive multi-step form covering:
 * - Background & Problem Statement
 * - Current State Analysis
 * - Root Cause Analysis (5 Whys / Fishbone)
 * - Target State Definition
 * - Countermeasures & Implementation Plan
 * - Tracking & Follow-up
 */

class A3ProblemSolvingForm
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
            case 1: $html .= $this->renderStep1Background($draftData); break;
            case 2: $html .= $this->renderStep2CurrentState($draftData); break;
            case 3: $html .= $this->renderStep3RootCause($draftData); break;
            case 4: $html .= $this->renderStep4TargetState($draftData); break;
            case 5: $html .= $this->renderStep5Countermeasures($draftData); break;
            case 6: $html .= $this->renderStep6Implementation($draftData); break;
        }
        
        $html .= $this->renderNavButtons($step);
        $html .= '</div>';
        return $html;
    }

    private function renderStep1Background(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 1: Background & Problem Statement</h2>
            <p class="text-slate-400 mb-6">Define the problem clearly and provide context.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="1">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Problem Title *</label>
                    <input type="text" name="problem_title" 
                        class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="Concise problem statement" 
                        value="' . htmlspecialchars($data['problem_title'] ?? '') . '" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Problem Background</label>
                    <textarea name="background" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                        rows="4" placeholder="Historical context and why this problem matters"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Problem Owner *</label>
                    <input type="text" name="problem_owner" 
                        class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="Name of responsible person" 
                        value="' . htmlspecialchars($data['problem_owner'] ?? '') . '" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Business Impact *</label>
                    <textarea name="impact" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                        rows="3" placeholder="Financial, operational, or customer impact"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep2CurrentState(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 2: Current State Analysis</h2>
            <p class="text-slate-400 mb-6">Document how the process currently operates and where the problem manifests.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="2">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Current Process Description</label>
                    <textarea name="current_process" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                        rows="4" placeholder="How is work currently done?"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Metrics (Current Performance) *</label>
                    <input type="text" name="current_metrics" 
                        class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="e.g., Cycle time: 8 hours, First-pass yield: 92%, Defects: 15/month" 
                        value="' . htmlspecialchars($data['current_metrics'] ?? '') . '" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Problem Symptoms (How we know there\'s a problem)</label>
                    <textarea name="symptoms" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                        rows="3" placeholder="Observable signs of the problem"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep3RootCause(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 3: Root Cause Analysis (5 Whys)</h2>
            <p class="text-slate-400 mb-6">Use the 5 Whys technique to dig into the root cause.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="3">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium mb-2">Why 1: Initial Problem</label>
                        <textarea name="why_1" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                            rows="2" placeholder="Why does this problem occur?"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Why 2: Digging Deeper</label>
                        <textarea name="why_2" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                            rows="2" placeholder="Why does that occur?"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Why 3: Going Further</label>
                        <textarea name="why_3" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                            rows="2" placeholder="Why does that occur?"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Why 4: Nearly There</label>
                        <textarea name="why_4" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                            rows="2" placeholder="Why does that occur?"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Why 5: Root Cause *</label>
                        <textarea name="why_5" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                            rows="2" placeholder="The fundamental root cause" required></textarea>
                    </div>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep4TargetState(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 4: Target State</h2>
            <p class="text-slate-400 mb-6">Define what success looks like after implementing improvements.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="4">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Ideal Future State Description *</label>
                    <textarea name="target_state" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                        rows="4" placeholder="What should the process look like?" required></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Target Metrics (Expected Improvement) *</label>
                    <input type="text" name="target_metrics" 
                        class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="e.g., Cycle time: 3 hours, First-pass yield: 99%, Defects: 2/month" 
                        value="' . htmlspecialchars($data['target_metrics'] ?? '') . '" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Success Criteria</label>
                    <textarea name="success_criteria" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                        rows="3" placeholder="How will we know we\'ve succeeded?"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep5Countermeasures(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 5: Countermeasures</h2>
            <p class="text-slate-400 mb-6">Propose specific solutions to address the root cause and achieve target state.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="5">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium mb-2">Countermeasure 1 *</label>
                        <input type="text" name="countermeasure_1" 
                            class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            placeholder="Specific action to take" required>
                        <textarea name="countermeasure_1_rationale" 
                            class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white mt-2" 
                            rows="2" placeholder="Why this will help"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Countermeasure 2</label>
                        <input type="text" name="countermeasure_2" 
                            class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            placeholder="Specific action to take">
                        <textarea name="countermeasure_2_rationale" 
                            class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white mt-2" 
                            rows="2" placeholder="Why this will help"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Countermeasure 3</label>
                        <input type="text" name="countermeasure_3" 
                            class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            placeholder="Specific action to take">
                        <textarea name="countermeasure_3_rationale" 
                            class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white mt-2" 
                            rows="2" placeholder="Why this will help"></textarea>
                    </div>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep6Implementation(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 6: Implementation Plan & Follow-up</h2>
            <p class="text-slate-400 mb-6">Create a detailed implementation timeline and follow-up schedule.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="6">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Implementation Timeline</label>
                    <textarea name="implementation_timeline" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                        rows="3" placeholder="When will each countermeasure be implemented?"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Resources Required</label>
                    <textarea name="resources" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" 
                        rows="3" placeholder="Budget, personnel, equipment, training, etc."></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Follow-up Schedule *</label>
                    <select name="followup_schedule" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" required>
                        <option value="">-- Select --</option>
                        <option>Weekly</option>
                        <option>Bi-weekly</option>
                        <option>Monthly</option>
                        <option>Quarterly</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Responsibility & Accountability</label>
                    <input type="text" name="responsibility" 
                        class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="Who is responsible for tracking progress?">
                </div>
                
                <div class="flex gap-2">
                    <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                        Save Draft
                    </button>
                    <button type="submit" name="submit_form" value="1" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm">
                        Submit A3
                    </button>
                </div>
            </form>
        </div>';
    }

    private function renderProgressBar(int $step): string
    {
        $steps = ['Background', 'Current State', 'Root Cause', 'Target State', 'Countermeasures', 'Implementation'];
        $html = '<div class="flex gap-2 mb-6 overflow-x-auto">';
        
        foreach ($steps as $i => $label) {
            $num = $i + 1;
            $isCurrent = $num == $step;
            $isComplete = $num < $step;
            $class = $isCurrent ? 'bg-teal-600' : ($isComplete ? 'bg-teal-900' : 'bg-slate-700');
            $textClass = $isCurrent || $isComplete ? 'text-white' : 'text-slate-400';
            
            $html .= '<div class="flex items-center flex-shrink-0">';
            $html .= '<div class="' . $class . ' ' . $textClass . ' w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold">' . $num . '</div>';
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
        $html .= '<h2 class="text-xl font-semibold">A3 Problem Solving - ' . htmlspecialchars($data['problem_title'] ?? 'Submitted') . '</h2>';
        $html .= '<div class="text-sm"><strong>Root Cause:</strong> ' . htmlspecialchars($data['why_5'] ?? '') . '</div>';
        $html .= '<div class="text-sm"><strong>Target Metrics:</strong> ' . htmlspecialchars($data['target_metrics'] ?? '') . '</div>';
        $html .= '<button onclick="window.print()" class="mt-4 px-4 py-2 bg-teal-600 rounded hover:bg-teal-500 text-sm">Print / Download PDF</button>';
        return $html . '</div>';
    }
}
