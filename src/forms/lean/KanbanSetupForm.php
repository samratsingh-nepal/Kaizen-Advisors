<?php
declare(strict_types=1);

/**
 * KanbanSetupForm.php
 * Lean Consulting Track - Kanban/Pull System Setup Form
 * 
 * Form to calculate takt time, buffer sizes, and container quantities
 * for implementing Kanban/pull systems.
 */

class KanbanSetupForm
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
            case 1: $html .= $this->renderStep1DemandAnalysis($draftData); break;
            case 2: $html .= $this->renderStep2TaktTimeCalculation($draftData); break;
            case 3: $html .= $this->renderStep3ContainerDesign($draftData); break;
            case 4: $html .= $this->renderStep4KanbanImplementation($draftData); break;
            case 5: $html .= $this->renderStep5ReviewSubmit($draftData); break;
        }
        
        $html .= $this->renderNavButtons($step);
        $html .= '</div>';
        return $html;
    }

    private function renderStep1DemandAnalysis(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 1: Demand Analysis</h2>
            <p class="text-slate-400 mb-6">Analyze customer demand patterns and production volume.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="1">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Product/Process Name *</label>
                    <input type="text" name="product_name" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="e.g., Standard Widget Assembly" value="' . htmlspecialchars($data['product_name'] ?? '') . '" required>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Daily Customer Demand *</label>
                        <input type="number" name="daily_demand" step="1" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            placeholder="Units/day" value="' . htmlspecialchars($data['daily_demand'] ?? '') . '" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Working Days/Month *</label>
                        <input type="number" name="working_days" step="1" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            placeholder="e.g., 22" value="' . htmlspecialchars($data['working_days'] ?? '22') . '" required>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Shift Length (hours) *</label>
                        <input type="number" name="shift_hours" step="0.5" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            placeholder="e.g., 8" value="' . htmlspecialchars($data['shift_hours'] ?? '8') . '" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Breaks/Downtime (minutes) *</label>
                        <input type="number" name="downtime_minutes" step="1" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            placeholder="e.g., 60" value="' . htmlspecialchars($data['downtime_minutes'] ?? '60') . '" required>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Demand Variability (Forecast Accuracy)</label>
                    <select name="demand_variability" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white">
                        <option value="">-- Select --</option>
                        <option value="very_stable">Very Stable (90-100% accuracy)</option>
                        <option value="stable">Stable (80-90% accuracy)</option>
                        <option value="variable">Variable (60-80% accuracy)</option>
                        <option value="highly_variable">Highly Variable (&lt;60% accuracy)</option>
                    </select>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep2TaktTimeCalculation(array $data): string
    {
        $shiftMinutes = ($data['shift_hours'] ?? 8) * 60 - ($data['downtime_minutes'] ?? 60);
        $taktTime = ($data['daily_demand'] && $shiftMinutes) ? ($shiftMinutes / $data['daily_demand']) : 0;
        
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 2: Takt Time Calculation</h2>
            <p class="text-slate-400 mb-6">Calculate the pace at which you need to produce to meet customer demand.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="2">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div class="bg-slate-700 rounded p-4 mb-6">
                    <h3 class="font-semibold text-sm mb-3">Takt Time Calculation</h3>
                    <div class="space-y-2 text-sm">
                        <p><strong>Available Production Time:</strong> ' . $shiftMinutes . ' minutes/day</p>
                        <p><strong>Customer Demand:</strong> ' . htmlspecialchars($data['daily_demand'] ?? 0) . ' units/day</p>
                        <p class="border-t border-slate-600 pt-2 text-teal-300"><strong>Takt Time = ' . number_format($taktTime, 2) . ' minutes/unit</strong></p>
                        <p class="text-xs text-slate-400">You must produce 1 unit every ' . number_format($taktTime, 2) . ' minutes to meet demand.</p>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Current Cycle Time (minutes/unit) *</label>
                    <input type="number" name="cycle_time" step="0.5" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="How long does one unit actually take?" value="' . htmlspecialchars($data['cycle_time'] ?? '') . '" required>
                </div>
                
                <div class="bg-slate-700 rounded p-3">
                    <p class="text-sm"><strong>Takt vs Cycle Time Gap:</strong></p>
                    <p class="text-xs text-slate-300">
                        ' . ($data['cycle_time'] && $taktTime ? ($data['cycle_time'] > $taktTime ? 
                            '⚠️ SLOWER than takt time - Need process improvement!' : 
                            '✓ Faster than takt time - Good production capability') : 'Enter cycle time to see gap') . '
                    </p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Lead Time for Supply/Setup (days)</label>
                    <input type="number" name="lead_time" step="0.5" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="How long to resupply materials?" value="' . htmlspecialchars($data['lead_time'] ?? '') . '">
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep3ContainerDesign(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 3: Container Design</h2>
            <p class="text-slate-400 mb-6">Define container sizes and quantities for Kanban cards.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="3">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Container Capacity (units/container) *</label>
                    <input type="number" name="container_capacity" step="1" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="e.g., 50 units per container" value="' . htmlspecialchars($data['container_capacity'] ?? '') . '" required>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Safety Stock (% of daily demand) *</label>
                        <input type="number" name="safety_stock_pct" step="1" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            placeholder="e.g., 10" value="' . htmlspecialchars($data['safety_stock_pct'] ?? '10') . '" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Buffer Stock Duration (days) *</label>
                        <input type="number" name="buffer_days" step="0.5" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                            placeholder="e.g., 0.5 days" value="' . htmlspecialchars($data['buffer_days'] ?? '0.5') . '" required>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Number of Kanban Cards/Containers *</label>
                    <input type="text" name="kanban_cards" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="Formula: (Daily Demand × (Replenishment Lead Time + Buffer Days) × Safety Stock %) / Container Capacity" 
                        value="' . htmlspecialchars($data['kanban_cards'] ?? '') . '">
                    <p class="text-xs text-slate-400 mt-1">This will be calculated based on your inputs.</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Container Description/Type</label>
                    <textarea name="container_description" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="2"
                        placeholder="e.g., Plastic bin 12x18x6 inches, weight: 50lbs max"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep4KanbanImplementation(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 4: Kanban Implementation Plan</h2>
            <p class="text-slate-400 mb-6">Define implementation details and monitoring plan.</p>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="4">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Kanban Card Color/System</label>
                    <input type="text" name="kanban_system" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        placeholder="e.g., Red=Replenish, Yellow=Low, Green=OK" value="' . htmlspecialchars($data['kanban_system'] ?? '') . '">
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Pull Signal Locations</label>
                    <textarea name="pull_signals" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="2"
                        placeholder="Where will Kanban cards be posted or visibility maintained?"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Replenishment Frequency *</label>
                    <select name="replenishment_frequency" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" required>
                        <option value="">-- Select --</option>
                        <option value="hourly">Hourly</option>
                        <option value="2hours">Every 2 hours</option>
                        <option value="4hours">Every 4 hours</option>
                        <option value="daily">Daily</option>
                        <option value="per_shift">Per Shift</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Implementation Start Date *</label>
                    <input type="date" name="implementation_date" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white"
                        value="' . htmlspecialchars($data['implementation_date'] ?? date('Y-m-d', strtotime('+1 week'))) . '" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2">Performance Metrics to Track</label>
                    <textarea name="performance_metrics" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white" rows="3"
                        placeholder="KPIs: Inventory turnover, lead time reduction, space utilization, production smoothness"></textarea>
                </div>
                
                <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                    Save Draft
                </button>
            </form>
        </div>';
    }

    private function renderStep5ReviewSubmit(array $data): string
    {
        return '
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h2 class="text-xl font-semibold mb-4">Step 5: Review & Submit</h2>
            <p class="text-slate-400 mb-6">Review your Kanban setup before final submission.</p>
            
            <div class="bg-slate-700 rounded p-4 mb-6 space-y-3">
                <h3 class="font-semibold text-sm">Setup Summary</h3>
                <div class="text-xs space-y-1 text-slate-300">
                    <p><strong>Product:</strong> ' . htmlspecialchars($data['product_name'] ?? '') . '</p>
                    <p><strong>Daily Demand:</strong> ' . htmlspecialchars($data['daily_demand'] ?? '') . ' units</p>
                    <p><strong>Container Capacity:</strong> ' . htmlspecialchars($data['container_capacity'] ?? '') . ' units</p>
                    <p><strong>Replenishment Frequency:</strong> ' . htmlspecialchars($data['replenishment_frequency'] ?? '') . '</p>
                </div>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="step" value="5">
                <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Training Completed?</label>
                    <select name="training_completed" class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded text-white">
                        <option value="">-- Select --</option>
                        <option value="yes">Yes - Team trained on Kanban system</option>
                        <option value="no">No - Training to be scheduled</option>
                    </select>
                </div>
                
                <div class="flex gap-2 pt-4">
                    <button type="submit" name="save_draft" value="1" class="px-4 py-2 bg-slate-700 rounded hover:bg-slate-600 text-sm">
                        Save Draft
                    </button>
                    <button type="submit" name="submit_form" value="1" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm">
                        Submit Kanban Setup
                    </button>
                </div>
            </form>
        </div>';
    }

    private function renderProgressBar(int $step): string
    {
        $steps = ['Demand Analysis', 'Takt Time', 'Containers', 'Implementation', 'Review'];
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
        if ($step < 5) $html .= '<a href="?step=' . ($step + 1) . '" class="px-4 py-2 bg-teal-600 rounded hover:bg-teal-500">Next →</a>';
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
        $html .= '<h2 class="text-xl font-semibold">Kanban Setup - ' . htmlspecialchars($data['product_name'] ?? 'Submitted') . '</h2>';
        $html .= '<button onclick="window.print()" class="mt-4 px-4 py-2 bg-teal-600 rounded hover:bg-teal-500 text-sm">Print / Download PDF</button>';
        return $html . '</div>';
    }
}
