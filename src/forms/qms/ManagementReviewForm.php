<?php
declare(strict_types=1);

/**
 * ManagementReviewForm.php
 * QMS Consulting Track - Management Review Template
 * 
 * Structured form to input quality policy updates, customer feedback summaries,
 * and resource needs for management review meetings.
 */

class ManagementReviewForm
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
            case 1: $html .= $this->renderStep1MeetingInfo($draftData); break;
            case 2: $html .= $this->renderStep2QMSPerformance($draftData); break;
            case 3: $html .= $this->renderStep3CustomerFocus($draftData); break;
            case 4: $html .= $this->renderStep4RisksOpportunities($draftData); break;
            case 5: $html .= $this->renderStep5Resources($draftData); break;
            case 6: $html .= $this->renderStep6Actions($draftData); break;
        }
        
        $html .= $this->renderNavButtons($step);
        $html .= '</div>';
        return $html;
    }

    private function renderStep1MeetingInfo(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 1: Meeting Information</h2>
            <p class="text-slate-400 mb-6">Document the management review meeting details.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="1">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Meeting Date *</label>
                        <input type="date" name="meeting_date" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            value="' . htmlspecialchars($data['meeting_date'] ?? date('Y-m-d')) . '" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Review Period (From)</label>
                        <input type="date" name="review_period_from" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            value="' . htmlspecialchars($data['review_period_from'] ?? '') . '">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Attendees *</label>
                    <textarea name="attendees" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="List management team members present" required></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">QMS Scope & Key Focus Areas</label>
                    <textarea name="scope_focus" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="What areas of the QMS are being reviewed?"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep2QMSPerformance(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 2: QMS Performance & Effectiveness</h2>
            <p class="text-slate-400 mb-6">Review KPIs, audit results, and overall QMS effectiveness.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="2">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Key Performance Indicators (KPIs) Performance</label>
                    <textarea name="kpi_performance" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="4"
                        placeholder="Document KPI trends (e.g., on-time delivery, defect rate, customer satisfaction)"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Internal Audit Findings Summary</label>
                    <textarea name="audit_findings" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="4"
                        placeholder="Summary of non-conformities, observations, and improvements"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Compliance Status (Regulatory/Contractual)</label>
                    <textarea name="compliance_status" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Any compliance issues or regulatory changes?"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">QMS Effectiveness Assessment</label>
                    <select name="qms_effectiveness" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white">
                        <option value="">-- Select --</option>
                        <option value="excellent">Excellent - All objectives met, continuous improvement culture</option>
                        <option value="good">Good - Most objectives met, some improvements needed</option>
                        <option value="adequate">Adequate - Meeting minimum requirements</option>
                        <option value="needs_improvement">Needs Improvement - Significant issues to address</option>
                    </select>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep3CustomerFocus(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 3: Customer Focus & Feedback</h2>
            <p class="text-slate-400 mb-6">Review customer satisfaction and feedback data.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="3">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Customer Satisfaction Score/Feedback Summary</label>
                    <textarea name="customer_satisfaction" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="4"
                        placeholder="Survey results, NPS scores, customer comments"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Complaints & Returns Summary</label>
                    <textarea name="complaints_returns" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Number and types of complaints/returns, trends"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Customer Requirements Changes</label>
                    <textarea name="customer_requirements_changes" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="New or changed customer requirements identified"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep4RisksOpportunities(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 4: Risks & Opportunities</h2>
            <p class="text-slate-400 mb-6">Identify external/internal risks and improvement opportunities.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="4">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">External Risks (Market, Regulatory, Supplier)</label>
                    <textarea name="external_risks" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Identify external threats to QMS or business"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Internal Risks & Vulnerabilities</label>
                    <textarea name="internal_risks" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Process weaknesses, resource gaps, skill gaps"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Opportunities for Improvement/Growth</label>
                    <textarea name="opportunities" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Market expansion, process optimization, efficiency gains"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep5Resources(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 5: Resource Assessment</h2>
            <p class="text-slate-400 mb-6">Review resource adequacy for QMS and business goals.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="5">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Personnel & Competence Needs</label>
                    <textarea name="personnel_needs" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Training needs, hiring requirements, succession planning"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Infrastructure & Technology Needs</label>
                    <textarea name="infrastructure_needs" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Equipment, software, facility improvements needed"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Budget Allocation for QMS/Improvements</label>
                    <input type="text" name="budget_allocation" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="Proposed budget amounts and allocation">
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep6Actions(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 6: Actions & Decisions</h2>
            <p class="text-slate-400 mb-6">Document management decisions and action items.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="6">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Quality Policy Updates/Changes *</label>
                    <textarea name="policy_updates" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Any changes to quality policy, goals, or strategic direction?" required></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Management Action Items</label>
                    <textarea name="action_items" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="4"
                        placeholder="Action items with owners and due dates"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Continuous Improvement Initiatives</label>
                    <textarea name="improvement_initiatives" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Approved improvement projects and priorities"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Next Review Date & Scope</label>
                    <input type="date" name="next_review_date" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        value="' . htmlspecialchars($data['next_review_date'] ?? '') . '">
                </div>
                
                <div class="flex gap-2">
                    <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                        Save Draft
                    </button>
                    <button type="submit" name="submit_form" value="1" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm">
                        Submit Review
                    </button>
                </div>
            </form>
        </div>';
    }

    private function renderProgressBar(int $step): string
    {
        $steps = ['Meeting Info', 'QMS Performance', 'Customer Focus', 'Risks & Opportunities', 'Resources', 'Actions'];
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
        $html .= '<h2 class="text-xl font-semibold">Management Review - ' . htmlspecialchars(date('F Y', strtotime($data['meeting_date'] ?? 'now'))) . '</h2>';
        $html .= '<p class="text-xs text-slate-400">Date: ' . htmlspecialchars($data['meeting_date'] ?? '') . '</p>';
        $html .= '<button onclick="window.print()" class="mt-4 px-4 py-2 bg-teal-600 rounded hover:bg-teal-500 text-sm">Print / Download PDF</button>';
        return $html . '</div>';
    }
}
