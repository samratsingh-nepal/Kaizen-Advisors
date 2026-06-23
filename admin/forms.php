<?php
require_once __DIR__ . '/../src/bootstrap.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance();
$csrf = new Csrf();
$pageTitle = 'Manage Forms';
$message = '';

$categories = $db->prepareAndExecute('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_form'])) {
    try {
        $csrf->validate();

        $title       = trim($_POST['title'] ?? '');
        $docId       = trim($_POST['doc_id'] ?? '');
        $revision    = max(1, (int)($_POST['revision'] ?? 1));
        $categoryId  = (int)($_POST['category_id'] ?? 0);

        if ($title === '' || $docId === '' || $categoryId <= 0) {
            throw new RuntimeException('Title, document ID, and category are required.');
        }

        $db->prepareAndExecute(
            'INSERT INTO forms (category_id, doc_id, revision, title, philosophy, instructions) VALUES (?,?,?,?,?,?)',
            [$categoryId, $docId, $revision, $title, '', '']
        );

        $formId = (int)$db->lastInsertId();
        header('Location: form_edit.php?form_id=' . $formId);
        exit;
    } catch (Exception $e) {
        $message = $e->getMessage();
    }
}

$forms = $db->prepareAndExecute(
    'SELECT f.*, c.name AS category_name FROM forms f LEFT JOIN categories c ON c.id = f.category_id ORDER BY f.created_at DESC',
    []
)->fetchAll();

include __DIR__ . '/../src/header.php';
?>
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-semibold">Manage Forms</h2>
        <p class="text-sm text-slate-400">Create and edit audit forms for clients.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 bg-red-950 border border-red-700 text-red-200 rounded text-sm"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<!-- Consulting Forms Shortcuts -->
<div class="mb-8 grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Lean Consulting Forms -->
    <a href="forms/lean/index.php" class="bg-gradient-to-br from-teal-900/30 to-teal-800/20 border border-teal-700 hover:border-teal-500 rounded-lg p-6 transition">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold text-teal-300">Lean Consulting Forms</h3>
                <p class="text-sm text-slate-400 mt-1">4 interactive tools for process improvement</p>
                <div class="flex gap-2 mt-3 flex-wrap">
                    <span class="px-2 py-1 bg-teal-900/50 text-teal-200 text-xs rounded">VSM</span>
                    <span class="px-2 py-1 bg-teal-900/50 text-teal-200 text-xs rounded">A3</span>
                    <span class="px-2 py-1 bg-teal-900/50 text-teal-200 text-xs rounded">5S</span>
                    <span class="px-2 py-1 bg-teal-900/50 text-teal-200 text-xs rounded">Kanban</span>
                </div>
            </div>
            <div class="text-3xl text-teal-500/30">→</div>
        </div>
    </a>

    <!-- QMS Consulting Forms -->
    <a href="forms/qms/index.php" class="bg-gradient-to-br from-purple-900/30 to-purple-800/20 border border-purple-700 hover:border-purple-500 rounded-lg p-6 transition">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold text-purple-300">QMS Consulting Forms</h3>
                <p class="text-sm text-slate-400 mt-1">4 ISO 9001 compliance documents</p>
                <div class="flex gap-2 mt-3 flex-wrap">
                    <span class="px-2 py-1 bg-purple-900/50 text-purple-200 text-xs rounded">ISO Audit</span>
                    <span class="px-2 py-1 bg-purple-900/50 text-purple-200 text-xs rounded">CAPA</span>
                    <span class="px-2 py-1 bg-purple-900/50 text-purple-200 text-xs rounded">Risk</span>
                    <span class="px-2 py-1 bg-purple-900/50 text-purple-200 text-xs rounded">MR</span>
                </div>
            </div>
            <div class="text-3xl text-purple-500/30">→</div>
        </div>
    </a>
</div>

<div class="grid gap-6 lg:grid-cols-2 mb-8">
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
        <h3 class="text-lg font-semibold mb-4">Create a new form</h3>
        <form method="POST">
            <?= $csrf->field() ?>
            <input type="hidden" name="create_form" value="1">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm text-slate-400">Form Title</label>
                    <input type="text" name="title" required class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200 focus:ring-2 focus:ring-teal-500" />
                </div>
                <div>
                    <label class="block text-sm text-slate-400">Document ID</label>
                    <input type="text" name="doc_id" required class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200 focus:ring-2 focus:ring-teal-500" />
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm text-slate-400">Revision</label>
                        <input type="number" name="revision" min="1" value="1" class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200 focus:ring-2 focus:ring-teal-500" />
                    </div>
                    <div>
                        <label class="block text-sm text-slate-400">Category</label>
                        <select name="category_id" required class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200 focus:ring-2 focus:ring-teal-500">
                            <option value="">Select category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">Create form</button>
                </div>
            </div>
        </form>
    </div>

    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
        <h3 class="text-lg font-semibold mb-4">Available categories</h3>
        <ul class="space-y-2 text-sm text-slate-300">
            <?php foreach ($categories as $cat): ?>
                <li><?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="bg-slate-800 rounded-lg border border-slate-700 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-slate-400 text-xs uppercase border-b border-slate-700">
            <tr>
                <th class="py-3 px-4 text-left">Form</th>
                <th class="px-4 text-left">Doc ID</th>
                <th class="px-4 text-left">Category</th>
                <th class="px-4 text-left">Revision</th>
                <th class="px-4 text-left">Created</th>
                <th class="px-4 text-left">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($forms)): ?>
                <tr>
                    <td colspan="6" class="px-4 py-6 text-center text-slate-500">No forms have been created yet.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($forms as $form): ?>
                    <tr class="border-b border-slate-700/50 hover:bg-slate-700/30">
                        <td class="py-3 px-4"><?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="px-4"><?= htmlspecialchars($form['doc_id'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="px-4"><?= htmlspecialchars($form['category_name'] ?? 'Unknown', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="px-4"><?= htmlspecialchars($form['revision'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="px-4"><?= date('Y-m-d', strtotime($form['created_at'])) ?></td>
                        <td class="px-4">
                            <a href="form_edit.php?form_id=<?= $form['id'] ?>" class="text-teal-400 hover:underline text-xs font-medium">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../src/footer.php'; ?>
