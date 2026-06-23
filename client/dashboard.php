<?php
require_once __DIR__ . '/../src/bootstrap.php';
$auth = new Auth();
$auth->requireClient();
$pageTitle = 'Client Dashboard';

$userId = $auth->getUserId();
$assignments = (new AssignmentManager())->getForClient($userId);

include __DIR__ . '/../src/header.php';
?>
<div class="mb-6">
    <h2 class="text-xl font-semibold">Your Assigned Audits</h2>
    <p class="text-sm text-slate-400">Complete and submit your assigned forms.</p>
</div>

<?php if (empty($assignments)): ?>
    <p class="text-slate-500">No forms assigned yet.</p>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($assignments as $a): ?>
            <div class="bg-slate-800 rounded-lg border border-slate-700 p-4 hover:border-teal-500/50 transition">
                <h3 class="font-semibold text-white"><?= htmlspecialchars($a['form_title']) ?></h3>
                <?php if (!empty($a['project_title'])): ?>
                    <p class="text-xs text-slate-400">Project: <?= htmlspecialchars($a['project_title'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <p class="text-xs text-slate-400"><?= $a['doc_id'] ?> · <?= $a['category'] ?></p>
                <p class="text-sm mt-2">Due: <?= $a['due_date'] ?: 'No due date' ?></p>
                <div class="flex justify-between items-center mt-3">
                    <span class="text-xs px-2 py-0.5 rounded <?= $a['submission_status'] === 'submitted' ? 'bg-teal-900 text-teal-300' : ($a['submission_status'] === 'draft' ? 'bg-amber-900 text-amber-300' : 'bg-slate-700 text-slate-400') ?>">
                        <?= $a['submission_status'] ?: 'Not started' ?>
                    </span>
                    <a href="<?= BASE_URL ?>/index.php?route=client_audit_fill&assignment=<?= $a['assignment_id'] ?>" class="text-teal-400 hover:text-teal-300 text-sm font-medium">Open &rarr;</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../src/footer.php'; ?>