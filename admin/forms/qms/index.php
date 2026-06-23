<?php
require_once __DIR__ . '/../../src/bootstrap.php';

$auth = new Auth();
$auth->requireAdmin();

$pageTitle = 'QMS Consulting Forms';

include __DIR__ . '/../../src/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-semibold">QMS Consulting Forms</h2>
        <p class="text-sm text-slate-400">Digital ISO 9001 compliance and quality management documents.</p>
    </div>
    <a href="../forms.php" class="text-teal-400 hover:underline text-sm">← Back to Forms</a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- ISO Internal Audit -->
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6 hover:border-teal-500 transition">
        <div class="flex items-start justify-between mb-3">
            <div>
                <h3 class="text-lg font-semibold">ISO 9001 Internal Audit</h3>
                <p class="text-xs text-slate-400 mt-1">Doc ID: ISO-AUDIT-001</p>
            </div>
            <span class="px-2 py-1 bg-purple-900/30 text-purple-300 text-xs rounded">Audit</span>
        </div>
        <p class="text-sm text-slate-300 mb-4">Multi-clause interactive form aligned with ISO 9001:2015 to record conformity, non-conformities, and evidence.</p>
        <div class="flex gap-2">
            <a href="iso_audit_form.php" class="px-3 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">
                Open Form
            </a>
            <a href="../form_edit.php?form_id=iso-audit-001" class="px-3 py-2 bg-slate-700 hover:bg-slate-600 rounded text-sm font-medium">
                Configure
            </a>
        </div>
    </div>

    <!-- CAPA -->
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6 hover:border-teal-500 transition">
        <div class="flex items-start justify-between mb-3">
            <div>
                <h3 class="text-lg font-semibold">CAPA (Corrective & Preventive Action)</h3>
                <p class="text-xs text-slate-400 mt-1">Doc ID: CAPA-001</p>
            </div>
            <span class="px-2 py-1 bg-purple-900/30 text-purple-300 text-xs rounded">Form</span>
        </div>
        <p class="text-sm text-slate-300 mb-4">Track problem descriptions, root cause investigations, immediate corrections, and long-term preventive actions.</p>
        <div class="flex gap-2">
            <a href="capa_form.php" class="px-3 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">
                Open Form
            </a>
            <a href="../form_edit.php?form_id=capa-001" class="px-3 py-2 bg-slate-700 hover:bg-slate-600 rounded text-sm font-medium">
                Configure
            </a>
        </div>
    </div>

    <!-- Risk Assessment -->
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6 hover:border-teal-500 transition">
        <div class="flex items-start justify-between mb-3">
            <div>
                <h3 class="text-lg font-semibold">Risk Assessment Register (FMEA)</h3>
                <p class="text-xs text-slate-400 mt-1">Doc ID: RISK-001</p>
            </div>
            <span class="px-2 py-1 bg-purple-900/30 text-purple-300 text-xs rounded">Register</span>
        </div>
        <p class="text-sm text-slate-300 mb-4">Grid input calculating Risk Priority Numbers (RPN) based on Severity × Occurrence × Detection with mitigation tracking.</p>
        <div class="flex gap-2">
            <a href="risk_form.php" class="px-3 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">
                Open Form
            </a>
            <a href="../form_edit.php?form_id=risk-001" class="px-3 py-2 bg-slate-700 hover:bg-slate-600 rounded text-sm font-medium">
                Configure
            </a>
        </div>
    </div>

    <!-- Management Review -->
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6 hover:border-teal-500 transition">
        <div class="flex items-start justify-between mb-3">
            <div>
                <h3 class="text-lg font-semibold">Management Review Template</h3>
                <p class="text-xs text-slate-400 mt-1">Doc ID: MGMT-REV-001</p>
            </div>
            <span class="px-2 py-1 bg-purple-900/30 text-purple-300 text-xs rounded">Template</span>
        </div>
        <p class="text-sm text-slate-300 mb-4">Structured form for quality policy updates, customer feedback summaries, and resource needs assessment.</p>
        <div class="flex gap-2">
            <a href="mgmt_review_form.php" class="px-3 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">
                Open Form
            </a>
            <a href="../form_edit.php?form_id=mgmt-rev-001" class="px-3 py-2 bg-slate-700 hover:bg-slate-600 rounded text-sm font-medium">
                Configure
            </a>
        </div>
    </div>
</div>

<div class="mt-8 bg-slate-700/50 border border-slate-700 rounded-lg p-4">
    <p class="text-xs text-slate-400">
        <strong>Note:</strong> These forms provide comprehensive QMS documentation aligned with ISO 9001:2015 standards. Each form includes multi-step wizards, draft saving, evidence tracking, and client view capabilities for secure document delivery.
    </p>
</div>

<?php include __DIR__ . '/../../src/footer.php'; ?>
