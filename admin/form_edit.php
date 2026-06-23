<?php
require_once __DIR__ . '/../src/bootstrap.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance();
$csrf = new Csrf();
$pageTitle = 'Edit Form';
$message = '';

$formId = isset($_GET['form_id']) ? (int)$_GET['form_id'] : 0;
if ($formId <= 0) {
    http_response_code(404);
    echo '<h1 class="text-white">Form not found.</h1>';
    exit;
}

$form = $db->prepareAndExecute(
    'SELECT * FROM forms WHERE id = ? LIMIT 1',
    [$formId]
)->fetch();

if (!$form) {
    http_response_code(404);
    echo '<h1 class="text-white">Form not found.</h1>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $csrf->validate();
        $title = trim($_POST['title'] ?? '');
        $philosophy = trim($_POST['philosophy'] ?? '');
        $instructions = trim($_POST['instructions'] ?? '');

        if ($title === '') {
            throw new RuntimeException('Form title cannot be blank.');
        }

        $db->prepareAndExecute(
            'UPDATE forms SET title=?, philosophy=?, instructions=? WHERE id=?',
            [$title, $philosophy, $instructions, $formId]
        );
        $message = 'Form updated successfully.';
        $form['title'] = $title;
        $form['philosophy'] = $philosophy;
        $form['instructions'] = $instructions;
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
    }
}

$fields = $db->prepareAndExecute(
    'SELECT * FROM form_fields WHERE form_id = ? ORDER BY field_order ASC, id ASC',
    [$formId]
)->fetchAll();

include __DIR__ . '/../src/header.php';
?>
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-semibold">Edit Form</h2>
        <p class="text-sm text-slate-400">Update form details and manage checkpoint fields.</p>
    </div>
    <a href="forms.php" class="text-teal-400 hover:underline text-sm">← Back to forms</a>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 bg-teal-900/30 border border-teal-600 text-teal-200 rounded text-sm"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<form method="POST" class="space-y-6">
    <?= $csrf->field() ?>
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h3 class="text-lg font-semibold mb-4">Form details</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm text-slate-400">Title</label>
                    <input type="text" name="title" value="<?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?>" required class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200" />
                </div>
                <div>
                    <label class="block text-sm text-slate-400">Philosophy</label>
                    <textarea name="philosophy" rows="4" class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200"><?= htmlspecialchars($form['philosophy'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div>
                    <label class="block text-sm text-slate-400">Instructions</label>
                    <textarea name="instructions" rows="4" class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200"><?= htmlspecialchars($form['instructions'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">Save form</button>
            </div>
        </div>
        <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
            <h3 class="text-lg font-semibold mb-4">Form fields</h3>
            <div class="space-y-3">
                <?php if (empty($fields)): ?>
                    <p class="text-sm text-slate-500">No fields added to this form yet.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="text-slate-400 text-xs uppercase border-b border-slate-700">
                                <tr><th class="py-3 px-3 text-left">Question</th><th class="px-3 text-left">Type</th><th class="px-3 text-left">Required</th><th class="px-3 text-left">Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($fields as $field): ?>
                                    <tr class="border-b border-slate-700/50 hover:bg-slate-700/30">
                                        <td class="py-3 px-3"><?= htmlspecialchars($field['checkpoint_question'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="px-3"><?= htmlspecialchars($field['input_type'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="px-3"><?= $field['is_required'] ? 'Yes' : 'No' ?></td>
                                        <td class="px-3">
                                            <a href="form_field_edit.php?field_id=<?= $field['id'] ?>" class="text-teal-400 hover:underline text-xs">Edit</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <a href="form_field_edit.php?form_id=<?= $formId ?>" class="inline-block text-teal-400 hover:underline text-sm">+ Add new field</a>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../src/footer.php'; ?>
