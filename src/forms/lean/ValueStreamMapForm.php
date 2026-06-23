<?php
declare(strict_types=1);

/**
 * ValueStreamMapForm.php
 * Lean Consulting Track - Value Stream Mapping (VSM) Tool
 * 
 * Digital input tool for mapping process steps, cycle times, changeover times,
 * and identifying bottlenecks in manufacturing/service processes.
 */

class ValueStreamMapForm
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

    /**
     * Renders the complete form with multi-step wizard
     * 
     * Steps:
     * 1. Process Overview (process name, timeline)
     * 2. Process Steps Input (add/edit process steps)
     * 3. Cycle Times & Changeovers
     * 4. Bottleneck Analysis
     * 5. Review & Submit
     */
    public function render(): string
    {
        $step = (int)($_GET['step'] ?? 1);
        $draftData = $this->loadDraft();
        
        $html = '<div class="space-y-6">';
        $html .= $this->renderProgressBar($step);
        
        switch ($step) {
            case 1:
                $html .= $this->renderStep1ProcessOverview($draftData);
                break;
            case 2:
                $html .= $this->renderStep2ProcessSteps($draftData);
                break;
            case 3:
                $html .= $this->renderStep3CycleTimes($draftData);
                break;
            case 4:
                $html .= $this->renderStep4BottleneckAnalysis($draftData);
                break;
            case 5:
                $html .= $this->renderStep5Review($draftData);
                break;
        }
        
        $html .= $this->renderNavButtons($step);
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Step 1: Process Overview
     */
    private function renderStep1ProcessOverview(array $data): string
    {
        $html = '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 1: Process Overview</h2>
            <p class="text-slate-400 mb-6">Provide a high-level summary of the process being mapped.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="1">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Process Name *</label>
                    <input type="text" name="process_name" 
                        class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="e.g., Order Fulfillment Process" 
                        value="' . htmlspecialchars($data['process_name'] ?? '') . '" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Current Lead Time (days) *</label>
                    <input type="number" name="current_lead_time" step="0.1"
                        class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="e.g., 5.5" 
                        value="' . htmlspecialchars($data['current_lead_time'] ?? '') . '" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Target Lead Time (days) *</label>
                    <input type="number" name="target_lead_time" step="0.1"
                        class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="e.g., 2.0" 
                        value="' . htmlspecialchars($data['target_lead_time'] ?? '') . '" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Current Daily Volume *</label>
                    <input type="number" name="daily_volume"
                        class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="e.g., 100 units/day" 
                        value="' . htmlspecialchars($data['daily_volume'] ?? '') . '" required>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
        
        return $html;
    }

    /**
     * Step 2: Process Steps Input (add/edit process steps)
     */
    private function renderStep2ProcessSteps(array $data): string
    {
        $html = '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 2: Process Steps</h2>
            <p class="text-slate-400 mb-6">Document each step in your process. Include both value-added and non-value-added activities.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="2">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div class="grid grid-cols-1 gap-4">
                    <div class="text-sm text-slate-400 mb-2">
                        Add process steps below. Click "Add Step" to add more rows.
                    </div>
                    
                    <table class="w-full text-sm">
                        <thead class="text-slate-300 text-xs uppercase">
                            <tr class="border-b border-slate-600">
                                <th class="text-left py-2">Step #</th>
                                <th class="text-left">Activity Description</th>
                                <th class="text-left">Value-Added?</th>
                                <th class="text-left">Owner</th>
                                <th class="w-10"></th>
                            </tr>
                        </thead>
                        <tbody class="space-y-2">
                            <tr>
                                <td class="py-2">1</td>
                                <td><input type="text" class="w-full px-2 py-1 bg-slate-700 rounded text-white text-xs" placeholder="Activity name"></td>
                                <td>
                                    <select class="w-full px-2 py-1 bg-slate-700 rounded text-white text-xs">
                                        <option>VA (Value-Added)</option>
                                        <option>NVA (Non-VA)</option>
                                        <option>BNVA (Business Necessary NVA)</option>
                                    </select>
                                </td>
                                <td><input type="text" class="w-full px-2 py-1 bg-slate-700 rounded text-white text-xs" placeholder="Department"></td>
                                <td><button type="button" class="text-red-400 hover:text-red-300">✕</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <button type="button" class="px-3 py-1 bg-teal-600 hover:bg-teal-500 rounded text-sm">
                    + Add Step
                </button>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
        
        return $html;
    }

    /**
     * Step 3: Cycle Times & Changeovers
     */
    private function renderStep3CycleTimes(array $data): string
    {
        $html = '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 3: Cycle Times & Changeovers</h2>
            <p class="text-slate-400 mb-6">Enter cycle times for each process step and changeover/wait times between steps.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="3">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <table class="w-full text-sm">
                    <thead class="text-slate-300 text-xs uppercase">
                        <tr class="border-b border-slate-600">
                            <th class="text-left py-2">Step</th>
                            <th class="text-left">Activity</th>
                            <th class="text-right">Cycle Time (min)</th>
                            <th class="text-right">Changeover (min)</th>
                            <th class="text-right">Queue Time (min)</th>
                        </tr>
                    </thead>
                    <tbody class="space-y-2">
                        <tr class="border-b border-slate-700">
                            <td class="py-2">1</td>
                            <td>Receive Order</td>
                            <td class="text-right"><input type="number" step="0.1" class="w-20 px-2 py-1 bg-slate-700 rounded text-white text-xs" placeholder="0"></td>
                            <td class="text-right"><input type="number" step="0.1" class="w-20 px-2 py-1 bg-slate-700 rounded text-white text-xs" placeholder="0"></td>
                            <td class="text-right"><input type="number" step="0.1" class="w-20 px-2 py-1 bg-slate-700 rounded text-white text-xs" placeholder="0"></td>
                        </tr>
                    </tbody>
                </table>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
        
        return $html;
    }

    /**
     * Step 4: Bottleneck Analysis
     */
    private function renderStep4BottleneckAnalysis(array $data): string
    {
        $html = '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 4: Bottleneck Analysis</h2>
            <p class="text-slate-400 mb-6">Identify the main bottlenecks limiting process flow and output.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="4">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Primary Bottleneck Step *</label>
                    <select name="primary_bottleneck" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" required>
                        <option value="">-- Select --</option>
                        <option>Step 1: Receive Order</option>
                        <option>Step 2: Processing</option>
                        <option>Step 3: QA Check</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Root Cause of Bottleneck</label>
                    <textarea name="bottleneck_cause" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3" 
                        placeholder="Explain why this step is the bottleneck (e.g., machine capacity, staff availability, supplier delays)"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Recommended Improvement</label>
                    <textarea name="bottleneck_improvement" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="Suggest specific improvements to address this bottleneck"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
        
        return $html;
    }

    /**
     * Step 5: Review & Submit
     */
    private function renderStep5Review(array $data): string
    {
        $html = '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 5: Review & Submit</h2>
            <p class="text-slate-400 mb-6">Review your Value Stream Map before final submission.</p>
            
            <div class="space-y-4 bg-slate-700 p-4 rounded mb-6">
                <h3 class="font-semibold text-sm">Process Summary</h3>
                <div class="text-xs space-y-1 text-slate-300">
                    <p><strong>Process:</strong> ' . htmlspecialchars($data['process_name'] ?? 'N/A') . '</p>
                    <p><strong>Current Lead Time:</strong> ' . htmlspecialchars($data['current_lead_time'] ?? 'N/A') . ' days</p>
                    <p><strong>Target Lead Time:</strong> ' . htmlspecialchars($data['target_lead_time'] ?? 'N/A') . ' days</p>
                    <p><strong>Daily Volume:</strong> ' . htmlspecialchars($data['daily_volume'] ?? 'N/A') . ' units</p>
                </div>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="5">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div class="flex gap-2">
                    <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                        Save Draft
                    </button>
                    <button type="submit" name="submit_form" value="1" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm">
                        Submit VSM
                    </button>
                </div>
            </form>
        </div>';
        
        return $html;
    }

    /**
     * Render progress bar showing current step
     */
    private function renderProgressBar(int $currentStep): string
    {
        $steps = ['Overview', 'Process Steps', 'Cycle Times', 'Bottlenecks', 'Review'];
        $html = '<div class="flex gap-2 mb-6">';
        
        foreach ($steps as $i => $label) {
            $num = $i + 1;
            $isCurrent = $num == $currentStep;
            $isComplete = $num < $currentStep;
            
            $class = $isCurrent ? 'bg-teal-600 text-white' : ($isComplete ? 'bg-teal-900 text-teal-300' : 'bg-slate-700 text-slate-400');
            $html .= '<div class="flex items-center flex-1">';
            $html .= '<div class="' . $class . ' w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold">' . $num . '</div>';
            $html .= '<span class="text-xs ml-1">' . htmlspecialchars($label) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '</div>';
        return $html;
    }

    /**
     * Render navigation buttons (Previous/Next)
     */
    private function renderNavButtons(int $currentStep): string
    {
        $html = '<div class="flex gap-4 mt-6">';
        
        if ($currentStep > 1) {
            $html .= '<a href="?step=' . ($currentStep - 1) . '" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600">
                ← Previous
            </a>';
        }
        
        if ($currentStep < 5) {
            $html .= '<a href="?step=' . ($currentStep + 1) . '" class="px-4 py-2 bg-teal-600 rounded hover:bg-teal-500">
                Next →
            </a>';
        }
        
        $html .= '</div>';
        return $html;
    }

    /**
     * Load draft data from database
     */
    private function loadDraft(): array
    {
        if (!$this->submissionId) {
            return [];
        }
        
        $data = $this->db->prepareAndExecute(
            'SELECT form_data FROM audit_submissions WHERE id = ? LIMIT 1',
            [$this->submissionId]
        )->fetch();
        
        return $data ? (array)json_decode($data['form_data'], true) : [];
    }

    /**
     * Save draft to database
     */
    public function saveDraft(array $data): int
    {
        // Implementation: Store in audit_submissions table
        return 1;
    }

    /**
     * Generate PDF for client download
     */
    public function generatePDF(): string
    {
        // Implementation: Return base64 PDF data
        return '';
    }

    /**
     * Render read-only client view
     */
    public function renderClientView(): string
    {
        $data = $this->loadDraft();
        
        $html = '<div class="bg-slate-800 rounded-lg border border-slate-700 p-6">';
        $html .= '<h2 class="text-xl font-semibold mb-4">Value Stream Map - ' . htmlspecialchars($data['process_name'] ?? 'Submitted') . '</h2>';
        $html .= '<div class="space-y-4 text-sm">';
        $html .= '<p><strong>Current Lead Time:</strong> ' . htmlspecialchars($data['current_lead_time'] ?? '') . ' days</p>';
        $html .= '<p><strong>Target Lead Time:</strong> ' . htmlspecialchars($data['target_lead_time'] ?? '') . ' days</p>';
        $html .= '<p><strong>Daily Volume:</strong> ' . htmlspecialchars($data['daily_volume'] ?? '') . ' units</p>';
        $html .= '</div>';
        $html .= '<button onclick="window.print()" class="mt-4 px-4 py-2 bg-teal-600 rounded hover:bg-teal-500 text-sm">
            Print / Download PDF
        </button>';
        $html .= '</div>';
        
        return $html;
    }
}
