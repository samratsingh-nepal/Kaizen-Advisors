<?php
require_once __DIR__ . '/../src/bootstrap.php';
$auth = new Auth();
$auth->requireClient();
$userId = $auth->getUserId();

$assignmentId = isset($_GET['assignment']) ? (int)$_GET['assignment'] : 0;
if (!$assignmentId) {
    header('Location: dashboard.php');
    exit;
}

$am = new AssignmentManager();
$assignment = $am->get($assignmentId);
if (!$assignment || $assignment['client_id'] != $userId) {
    die('Invalid assignment.');
}

$db = Database::getInstance();
$formRenderer = new FormRenderer();
$formHandler = new FormHandler();

// Check for existing submission
$submission = $db->prepareAndExecute(
    "SELECT * FROM audit_submissions WHERE assignment_id = ?",
    [$assignmentId]
)->fetch();

$submissionId = $submission ? $submission['id'] : null;
$existingData = [];
if ($submission) {
    // Load existing results
    $results = $db->prepareAndExecute(
        "SELECT field_id, selected_status, findings_notes, text_response FROM audit_results WHERE submission_id = ?",
        [$submissionId]
    )->fetchAll();
    foreach ($results as $r) {
        $existingData[$r['field_id']] = [
            'selected_status' => $r['selected_status'],
            'findings_notes'  => $r['findings_notes'],
            'text_response'   => $r['text_response'],
        ];
    }
}

// Process POST
$message = '';
$messageType = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        (new Csrf())->validate();
        $result = $formHandler->handle($_POST, $assignmentId, $userId);
        if ($result['success']) {
            $message = 'Submission saved successfully.';
            if ($_POST['submit_action'] === 'submit') {
                $message = 'Audit submitted successfully.';
            }
            // Refresh submission data
            $submission = $db->prepareAndExecute(
                "SELECT * FROM audit_submissions WHERE assignment_id = ?",
                [$assignmentId]
            )->fetch();
            $submissionId = $submission['id'];
            // Reload existing data
            $existingData = [];
            $results = $db->prepareAndExecute(
                "SELECT field_id, selected_status, findings_notes, text_response FROM audit_results WHERE submission_id = ?",
                [$submissionId]
            )->fetchAll();
            foreach ($results as $r) {
                $existingData[$r['field_id']] = [
                    'selected_status' => $r['selected_status'],
                    'findings_notes'  => $r['findings_notes'],
                    'text_response'   => $r['text_response'],
                ];
            }
        } else {
            $message = implode(', ', $result['errors']);
            $messageType = 'error';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

$pageTitle = 'Audit: ' . $assignment['title'];
include __DIR__ . '/../src/header.php';

$isSubmitted = $submission && $submission['status'] === 'submitted';
?>
<div class="mb-4 flex justify-between items-center">
    <div>
        <h2 class="text-xl font-semibold"><?= htmlspecialchars($assignment['title']) ?></h2>
        <p class="text-sm text-slate-400"><?= $assignment['doc_id'] ?> Rev.<?= $assignment['revision'] ?> · <?= $assignment['category_name'] ?></p>
        <?php if ($assignment['philosophy']): ?>
            <div class="mt-2 p-3 bg-teal-950/30 border border-teal-800 rounded text-sm text-teal-300 italic"><?= nl2br(htmlspecialchars($assignment['philosophy'])) ?></div>
        <?php endif; ?>
    </div>
    <?php if ($isSubmitted): ?>
        <span class="px-3 py-1 bg-teal-900 text-teal-300 rounded-full text-sm font-medium">Submitted</span>
    <?php endif; ?>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 <?= $messageType === 'error' ? 'bg-red-950 border-red-700 text-red-200' : 'bg-teal-900/30 border-teal-600 text-teal-200' ?> border rounded text-sm"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if ($isSubmitted): ?>
    <div class="bg-slate-800 p-6 rounded-lg border border-slate-700">
        <p class="text-slate-400">This audit has been submitted and is now read‑only.</p>
        <a href="reports.php?submission=<?= $submissionId ?>" class="mt-3 inline-block text-teal-400 hover:underline">View Report</a>
    </div>
<?php else: ?>
    <form method="POST" id="auditForm">
        <?= (new Csrf())->field() ?>
        <input type="hidden" name="submission_id" value="<?= $submissionId ?>">

        <!-- Metadata fields (included in form_fields, but we render them separately for better UX) -->
        <!-- We'll rely on the FormRenderer to render the fields, but we need to pass metadata separately -->
        <!-- For simplicity, we'll include hidden fields for metadata or let FormRenderer handle all fields -->
        <!-- Actually, FormRenderer renders all fields from form_fields. We'll render the entire form using it. -->

        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <?= $formRenderer->render($assignment['form_id'], $existingData) ?>
        </div>

        <!-- Action Plan Matrix -->
        <div class="mt-8 bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h3 class="text-sm font-semibold uppercase tracking-wider text-teal-400 border-b border-slate-700 pb-2 mb-4">Action Plans</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="py-2 text-left">Finding</th>
                            <th class="py-2 text-left">Corrective Action</th>
                            <th class="py-2 text-left">Owner</th>
                            <th class="py-2 text-left">Due Date</th>
                            <th class="py-2 text-left">Status</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody id="action-plan-tbody">
                        <!-- Existing action plans will be populated via JS or server-side -->
                        <?php
                        $actionPlans = $submission ? $db->prepareAndExecute(
                            "SELECT * FROM action_plans WHERE submission_id = ?",
                            [$submissionId]
                        )->fetchAll() : [];
                        $idx = 0;
                        foreach ($actionPlans as $ap):
                        ?>
                            <tr class="action-plan-row border-b border-slate-700/50">
                                <td><input type="text" name="action_plan[<?= $idx ?>][finding]" value="<?= htmlspecialchars($ap['finding']) ?>" class="w-full bg-transparent border-b border-slate-600 px-1 py-1 text-slate-200 focus:ring-0 focus:border-teal-500"></td>
                                <td><input type="text" name="action_plan[<?= $idx ?>][corrective_action]" value="<?= htmlspecialchars($ap['corrective_action']) ?>" class="w-full bg-transparent border-b border-slate-600 px-1 py-1 text-slate-200 focus:ring-0 focus:border-teal-500"></td>
                                <td><input type="text" name="action_plan[<?= $idx ?>][owner]" value="<?= htmlspecialchars($ap['owner']) ?>" class="w-full bg-transparent border-b border-slate-600 px-1 py-1 text-slate-200 focus:ring-0 focus:border-teal-500"></td>
                                <td><input type="date" name="action_plan[<?= $idx ?>][due_date]" value="<?= $ap['due_date'] ?>" class="w-full bg-transparent border-b border-slate-600 px-1 py-1 text-slate-200 focus:ring-0 focus:border-teal-500"></td>
                                <td>
                                    <select name="action_plan[<?= $idx ?>][status]" class="bg-transparent border-b border-slate-600 px-1 py-1 text-slate-200 focus:ring-0 focus:border-teal-500">
                                        <option value="open" <?= $ap['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                                        <option value="in_progress" <?= $ap['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                        <option value="closed" <?= $ap['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                                    </select>
                                </td>
                                <td><button type="button" class="remove-ap-row text-red-400 hover:text-red-300 text-sm">✕</button></td>
                            </tr>
                        <?php $idx++; endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button type="button" id="addActionPlanBtn" class="mt-3 text-teal-400 hover:text-teal-300 text-sm font-medium">+ Add Row</button>
        </div>

        <!-- Action buttons -->
        <div class="mt-6 flex gap-3">
            <button type="submit" name="submit_action" value="draft" class="px-4 py-2 bg-slate-700 hover:bg-slate-600 rounded text-sm font-medium transition">Save Draft</button>
            <button type="submit" name="submit_action" value="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium transition">Submit Audit</button>
        </div>
    </form>

    <!-- Template for new action plan row (hidden) -->
    <template id="action-plan-template">
        <tr class="action-plan-row border-b border-slate-700/50">
            <td><input type="text" name="action_plan[__IDX__][finding]" class="w-full bg-transparent border-b border-slate-600 px-1 py-1 text-slate-200 focus:ring-0 focus:border-teal-500"></td>
            <td><input type="text" name="action_plan[__IDX__][corrective_action]" class="w-full bg-transparent border-b border-slate-600 px-1 py-1 text-slate-200 focus:ring-0 focus:border-teal-500"></td>
            <td><input type="text" name="action_plan[__IDX__][owner]" class="w-full bg-transparent border-b border-slate-600 px-1 py-1 text-slate-200 focus:ring-0 focus:border-teal-500"></td>
            <td><input type="date" name="action_plan[__IDX__][due_date]" class="w-full bg-transparent border-b border-slate-600 px-1 py-1 text-slate-200 focus:ring-0 focus:border-teal-500"></td>
            <td>
                <select name="action_plan[__IDX__][status]" class="bg-transparent border-b border-slate-600 px-1 py-1 text-slate-200 focus:ring-0 focus:border-teal-500">
                    <option value="open">Open</option>
                    <option value="in_progress">In Progress</option>
                    <option value="closed">Closed</option>
                </select>
            </td>
            <td><button type="button" class="remove-ap-row text-red-400 hover:text-red-300 text-sm">✕</button></td>
        </tr>
    </template>
<?php endif; ?>

<?php include __DIR__ . '/../src/footer.php'; ?>