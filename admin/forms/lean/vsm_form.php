<?php
require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/forms/lean/ValueStreamMapForm.php';

$auth = new Auth();
$auth->requireAdmin();

$pageTitle = 'Value Stream Mapping Form';
$submissionId = (int)($_GET['submission_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $csrf = new Csrf();
        $csrf->validate();
        
        $db = Database::getInstance();
        $formData = json_encode($_POST);
        
        if ($_POST['save_draft'] ?? false) {
            // Save draft
            if ($submissionId) {
                $db->prepareAndExecute('UPDATE audit_submissions SET form_data = ? WHERE id = ?', [$formData, $submissionId]);
            } else {
                $db->prepareAndExecute(
                    'INSERT INTO audit_submissions (assignment_id, form_id, status, form_data, updated_at) VALUES (?,?,?,?,?)',
                    [1, 1, 'draft', $formData, date('Y-m-d H:i:s')]
                );
                $submissionId = (int)$db->lastInsertId();
            }
            header('Location: ?submission_id=' . $submissionId . '&saved=1');
            exit;
        } elseif ($_POST['submit_form'] ?? false) {
            // Submit form
            $db->prepareAndExecute(
                'UPDATE audit_submissions SET status = ?, form_data = ?, submitted_at = ?, updated_at = ? WHERE id = ?',
                ['submitted', $formData, date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), $submissionId]
            );
            header('Location: index.php?submitted=1');
            exit;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$form = new ValueStreamMapForm(1, $submissionId);
include __DIR__ . '/../../src/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-semibold">Value Stream Mapping Tool</h2>
        <p class="text-sm text-slate-400">Map process steps, cycle times, and identify bottlenecks.</p>
    </div>
    <a href="index.php" class="text-teal-400 hover:underline text-sm">← Back</a>
</div>

<?php if (isset($_GET['saved'])): ?>
    <div class="mb-4 p-3 bg-teal-900/30 border border-teal-600 text-teal-200 rounded text-sm">Draft saved successfully.</div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="mb-4 p-3 bg-red-950 border border-red-700 text-red-200 rounded text-sm"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?= $form->render() ?>

<?php include __DIR__ . '/../../src/footer.php'; ?>
