<?php
require_once __DIR__ . '/../../src/bootstrap.php';

$auth = new Auth();
$auth->requireAdmin();

$pageTitle = 'Lean Consulting Forms';

include __DIR__ . '/../../src/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-semibold">Lean Consulting Forms</h2>
        <p class="text-sm text-slate-400">Digital tools for Lean process improvement consulting.</p>
    </div>
    <a href="../forms.php" class="text-teal-400 hover:underline text-sm">← Back to Forms</a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Value Stream Mapping -->
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6 hover:border-teal-500 transition">
        <div class="flex items-start justify-between mb-3">
            <div>
                <h3 class="text-lg font-semibold">Value Stream Mapping (VSM)</h3>
                <p class="text-xs text-slate-400 mt-1">Doc ID: VSM-001</p>
            </div>
            <span class="px-2 py-1 bg-teal-900/30 text-teal-300 text-xs rounded">Tool</span>
        </div>
        <p class="text-sm text-slate-300 mb-4">Digital input tool for mapping process steps, cycle times, changeover times, and identifying bottlenecks.</p>
        <div class="flex gap-2">
            <a href="vsm_form.php" class="px-3 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">
                Open Form
            </a>
            <a href="../form_edit.php?form_id=vsm-001" class="px-3 py-2 bg-slate-700 hover:bg-slate-600 rounded text-sm font-medium">
                Configure
            </a>
        </div>
    </div>

    <!-- A3 Problem Solving -->
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6 hover:border-teal-500 transition">
        <div class="flex items-start justify-between mb-3">
            <div>
                <h3 class="text-lg font-semibold">A3 Problem Solving</h3>
                <p class="text-xs text-slate-400 mt-1">Doc ID: A3-001</p>
            </div>
            <span class="px-2 py-1 bg-teal-900/30 text-teal-300 text-xs rounded">Form</span>
        </div>
        <p class="text-sm text-slate-300 mb-4">Multi-step form for structured problem-solving with root cause analysis and implementation planning.</p>
        <div class="flex gap-2">
            <a href="a3_form.php" class="px-3 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">
                Open Form
            </a>
            <a href="../form_edit.php?form_id=a3-001" class="px-3 py-2 bg-slate-700 hover:bg-slate-600 rounded text-sm font-medium">
                Configure
            </a>
        </div>
    </div>

    <!-- 5S Audit -->
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6 hover:border-teal-500 transition">
        <div class="flex items-start justify-between mb-3">
            <div>
                <h3 class="text-lg font-semibold">5S Audit Checklist</h3>
                <p class="text-xs text-slate-400 mt-1">Doc ID: 5S-001</p>
            </div>
            <span class="px-2 py-1 bg-teal-900/30 text-teal-300 text-xs rounded">Audit</span>
        </div>
        <p class="text-sm text-slate-300 mb-4">Interactive scoring form evaluating Sort, Set in Order, Shine, Standardize, and Sustain (1-5 metrics).</p>
        <div class="flex gap-2">
            <a href="5s_form.php" class="px-3 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">
                Open Form
            </a>
            <a href="../form_edit.php?form_id=5s-001" class="px-3 py-2 bg-slate-700 hover:bg-slate-600 rounded text-sm font-medium">
                Configure
            </a>
        </div>
    </div>

    <!-- Kanban Setup -->
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6 hover:border-teal-500 transition">
        <div class="flex items-start justify-between mb-3">
            <div>
                <h3 class="text-lg font-semibold">Kanban/Pull System Setup</h3>
                <p class="text-xs text-slate-400 mt-1">Doc ID: KANBAN-001</p>
            </div>
            <span class="px-2 py-1 bg-teal-900/30 text-teal-300 text-xs rounded">Tool</span>
        </div>
        <p class="text-sm text-slate-300 mb-4">Calculator for takt time, buffer sizes, and container quantities with automatic RPN computation.</p>
        <div class="flex gap-2">
            <a href="kanban_form.php" class="px-3 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">
                Open Form
            </a>
            <a href="../form_edit.php?form_id=kanban-001" class="px-3 py-2 bg-slate-700 hover:bg-slate-600 rounded text-sm font-medium">
                Configure
            </a>
        </div>
    </div>
</div>

<div class="mt-8 bg-slate-700/50 border border-slate-700 rounded-lg p-4">
    <p class="text-xs text-slate-400">
        <strong>Note:</strong> These forms provide interactive, step-by-step guidance for Lean consulting. Clients can save drafts and view completed forms in their document vault. Each form includes draft saving, client view mode, and PDF export capabilities.
    </p>
</div>

<?php include __DIR__ . '/../../src/footer.php'; ?>
