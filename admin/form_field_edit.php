<?php
require_once __DIR__ . '/../src/bootstrap.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance();
$csrf = new Csrf();
$pageTitle = 'Form Field Editor';
$message = '';

$formId = isset($_GET['form_id']) ? (int)$_GET['form_id'] : 0;
$fieldId = isset($_GET['field_id']) ? (int)$_GET['field_id'] : 0;

$form = null;
$field = null;
if ($fieldId > 0) {
    $field = $db->prepareAndExecute('SELECT * FROM form_fields WHERE id = ? LIMIT 1', [$fieldId])->fetch();
    if (!$field) {
        http_response_code(404);
        echo '<h1 class="text-white">Field not found.</h1>';
        exit;
    }
    $formId = (int)$field['form_id'];
}

if ($formId > 0) {
    $form = $db->prepareAndExecute('SELECT id, title FROM forms WHERE id = ? LIMIT 1', [$formId])->fetch();
}

if (!$form) {
    http_response_code(404);
    echo '<h1 class="text-white">Form not found.</h1>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $csrf->validate();

        $section = trim($_POST['section_name'] ?? '');
        $question = trim($_POST['checkpoint_question'] ?? '');
        $inputType = trim($_POST['input_type'] ?? 'text');
        $options = trim($_POST['options_json'] ?? '');
        $isRequired = isset($_POST['is_required']) ? 1 : 0;
        $order = max(0, (int)($_POST['field_order'] ?? 0));

        if ($question === '') {
            throw new RuntimeException('Checkpoint question cannot be blank.');
        }

        if (!in_array($inputType, ['text','textarea','number','date','email','select','checkbox','radio','status_grid'], true)) {
            $inputType = 'text';
        }

        $optionsJson = null;
        if (in_array($inputType, ['select', 'checkbox', 'radio'], true)) {
            $optionsJson = json_encode(array_values(array_filter(array_map('trim', explode('\n', str_replace('\r', '', $options))))));
        }

        if ($fieldId > 0) {
            $db->prepareAndExecute(
                'UPDATE form_fields SET section_name=?, checkpoint_question=?, input_type=?, options_json=?, is_required=?, field_order=? WHERE id=?',
                [$section, $question, $inputType, $optionsJson, $isRequired, $order, $fieldId]
            );
            $message = 'Field updated successfully.';
        } else {
            $db->prepareAndExecute(
                'INSERT INTO form_fields (form_id, section_name, checkpoint_question, input_type, options_json, is_required, field_order) VALUES (?,?,?,?,?,?,?)',
                [$formId, $section, $question, $inputType, $optionsJson, $isRequired, $order]
            );
            $message = 'Field added successfully.';
        }

        if ($fieldId === 0) {
            header('Location: form_edit.php?form_id=' . $formId);
            exit;
        }

    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
    }
}

include __DIR__ . '/../src/header.php';
?>
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-semibold"><?= $field ? 'Edit Field' : 'Add New Field' ?></h2>
        <p class="text-sm text-slate-400">Configure the checkpoint question and display type for this form.</p>
    </div>
    <a href="form_edit.php?form_id=<?= $formId ?>" class="text-teal-400 hover:underline text-sm">← Back to form</a>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 bg-teal-900/30 border border-teal-600 text-teal-200 rounded text-sm"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<form method="POST" class="space-y-6 bg-slate-800 rounded-lg border border-slate-700 p-6">
    <?= $csrf->field() ?>
    <div class="grid gap-4 lg:grid-cols-2">
        <div>
            <label class="block text-sm text-slate-400">Section name</label>
            <input type="text" name="section_name" value="<?= htmlspecialchars($field['section_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200" />
        </div>
        <div>
            <label class="block text-sm text-slate-400">Field order</label>
            <input type="number" name="field_order" min="0" value="<?= htmlspecialchars($field['field_order'] ?? '0', ENT_QUOTES, 'UTF-8') ?>" class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200" />
        </div>
    </div>

    <div>
        <label class="block text-sm text-slate-400">Checkpoint question</label>
        <textarea name="checkpoint_question" rows="3" required class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200"><?= htmlspecialchars($field['checkpoint_question'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div>
            <label class="block text-sm text-slate-400">Input type</label>
            <select name="input_type" class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200">
                <?php foreach (['text','textarea','number','date','email','select','checkbox','radio','status_grid'] as $type): ?>
                    <option value="<?= $type ?>" <?= ($field['input_type'] ?? 'text') === $type ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $type)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex items-end">
            <label class="flex items-center gap-2 text-sm text-slate-400">
                <input type="checkbox" name="is_required" value="1" <?= !empty($field['is_required']) ? 'checked' : '' ?> class="accent-teal-400" />
                Required field
            </label>
        </div>
    </div>

    <div>
        <label class="block text-sm text-slate-400">Options (one per line)</label>
        <textarea name="options_json" rows="5" class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200"><?= htmlspecialchars(is_array(json_decode($field['options_json'] ?? '[]', true)) ? implode("\n", json_decode($field['options_json'] ?? '[]', true)) : '', ENT_QUOTES, 'UTF-8') ?></textarea>
        <p class="text-xs text-slate-500 mt-1">Only required for select, checkbox, and radio input types.</p>
    </div>

    <div class="flex justify-end gap-3">
        <a href="form_edit.php?form_id=<?= $formId ?>" class="px-4 py-2 bg-slate-700 rounded text-sm">Cancel</a>
        <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">Save field</button>
    </div>
</form>

<?php include __DIR__ . '/../src/footer.php'; ?>
