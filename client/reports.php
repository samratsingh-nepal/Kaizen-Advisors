<?php
require_once __DIR__ . '/../src/bootstrap.php';
$auth = new Auth();
$auth->requireClient();
$userId = $auth->getUserId();
$pageTitle = 'My Reports';

$db = Database::getInstance();

// Get all submissions for this client
$submissions = $db->prepareAndExecute(
    "SELECT s.*, f.title AS form_title, f.doc_id
     FROM audit_submissions s
     JOIN client_form_assignments cfa ON cfa.id = s.assignment_id
     JOIN forms f ON f.id = cfa.form_id
     WHERE cfa.client_id = ? AND s.status = 'submitted'
     ORDER BY s.submission_date DESC",
    [$userId]
)->fetchAll();

if (isset($_GET['export']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $check = $db->prepareAndExecute(
        "SELECT s.id FROM audit_submissions s
         JOIN client_form_assignments cfa ON cfa.id = s.assignment_id
         WHERE s.id = ? AND cfa.client_id = ?",
        [$id, $userId]
    )->fetch();
    if ($check) {
        $report = new ReportGenerator();
        if ($_GET['export'] === 'csv') {
            $report->exportCsv($id);
            exit;
        } elseif ($_GET['export'] === 'pdf') {
            $report->exportPdf($id);
            exit;
        }
    }
}

include __DIR__ . '/../src/header.php';
?>
<h2 class="text-xl font-semibold mb-4">Completed Audits</h2>

<?php if (empty($submissions)): ?>
    <p class="text-slate-500">No submitted audits yet.</p>
<?php else: ?>
    <div class="overflow-x-auto bg-slate-800 rounded-lg border border-slate-700">
        <table class="w-full text-sm">
            <thead class="text-slate-400 text-xs uppercase border-b border-slate-700">
                <tr><th class="py-3 px-4 text-left">Form</th><th class="px-4 text-left">Location</th><th class="px-4 text-left">Date</th><th class="px-4 text-left">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($submissions as $s): ?>
                    <tr class="border-b border-slate-700/50 hover:bg-slate-700/30">
                        <td class="py-3 px-4"><?= htmlspecialchars($s['form_title']) ?> (<?= $s['doc_id'] ?>)</td>
                        <td class="px-4"><?= htmlspecialchars($s['location']) ?></td>
                        <td class="px-4"><?= $s['submission_date'] ? date('Y-m-d', strtotime($s['submission_date'])) : '-' ?></td>
                        <td class="px-4 space-x-2">
                            <a href="?export=csv&id=<?= $s['id'] ?>" class="text-teal-400 hover:underline text-xs">CSV</a>
                            <a href="?export=pdf&id=<?= $s['id'] ?>" class="text-teal-400 hover:underline text-xs">PDF</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../src/footer.php'; ?>