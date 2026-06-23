<?php
require_once __DIR__ . '/../src/bootstrap.php';
$auth = new Auth();
$auth->requireAdmin();
$pageTitle = 'Admin Dashboard';

$db = Database::getInstance();

// Stats
$totalClients = $db->prepareAndExecute("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn();
$totalForms = $db->prepareAndExecute("SELECT COUNT(*) FROM forms")->fetchColumn();
$totalSubmissions = $db->prepareAndExecute("SELECT COUNT(*) FROM audit_submissions WHERE status='submitted'")->fetchColumn();

// Recent submissions
$recent = $db->prepareAndExecute(
    "SELECT s.id, s.submission_date, u.company_name, f.title, s.status
     FROM audit_submissions s
     JOIN client_form_assignments cfa ON cfa.id = s.assignment_id
     JOIN users u ON u.id = cfa.client_id
     JOIN forms f ON f.id = cfa.form_id
     ORDER BY s.updated_at DESC LIMIT 10"
)->fetchAll();

include __DIR__ . '/../src/header.php';
?>
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
    <div class="stat-card bg-slate-800 p-4 rounded-lg border border-slate-700">
        <p class="text-slate-400 text-xs uppercase">Total Clients</p>
        <p class="text-2xl font-bold text-white"><?= $totalClients ?></p>
    </div>
    <div class="stat-card bg-slate-800 p-4 rounded-lg border border-slate-700">
        <p class="text-slate-400 text-xs uppercase">Active Forms</p>
        <p class="text-2xl font-bold text-white"><?= $totalForms ?></p>
    </div>
    <div class="stat-card bg-slate-800 p-4 rounded-lg border border-slate-700">
        <p class="text-slate-400 text-xs uppercase">Submissions</p>
        <p class="text-2xl font-bold text-white"><?= $totalSubmissions ?></p>
    </div>
    <div class="stat-card bg-slate-800 p-4 rounded-lg border border-slate-700">
        <p class="text-slate-400 text-xs uppercase">Overdue</p>
        <p class="text-2xl font-bold text-amber-400"><?= count($overdue) ?></p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div>
        <h3 class="text-sm font-semibold uppercase tracking-wider text-teal-400 border-b border-slate-700 pb-2 mb-4">Recent Submissions</h3>
        <?php if ($recent): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-slate-500 text-xs uppercase">
                        <tr><th class="text-left py-2">Client</th><th class="text-left">Form</th><th class="text-left">Status</th><th class="text-left">Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $row): ?>
                            <tr class="border-b border-slate-800">
                                <td class="py-2"><?= htmlspecialchars($row['company_name']) ?></td>
                                <td><?= htmlspecialchars($row['title']) ?></td>
                                <td><span class="px-2 py-0.5 rounded text-xs font-medium <?= $row['status'] === 'submitted' ? 'bg-teal-900 text-teal-300' : 'bg-slate-700 text-slate-400' ?>"><?= $row['status'] ?></span></td>
                                <td><?= $row['submission_date'] ? date('Y-m-d', strtotime($row['submission_date'])) : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-slate-500 text-sm">No submissions yet.</p>
        <?php endif; ?>
    </div>

</div>
<?php include __DIR__ . '/../src/footer.php'; ?>