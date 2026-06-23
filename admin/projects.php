<?php
require_once __DIR__ . '/../src/bootstrap.php';
$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance();
$csrf = new Csrf();
$pageTitle = 'Projects';
$message = '';

$clients = $db->prepareAndExecute('SELECT id, company_name FROM users WHERE role = ? ORDER BY company_name', ['client'])->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_project'])) {
    try {
        $csrf->validate();

        $clientId = (int)($_POST['client_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $startDate = trim($_POST['start_date'] ?? '');
        $endDate = trim($_POST['end_date'] ?? '');

        if ($clientId <= 0 || $title === '') {
            throw new RuntimeException('Client and title are required.');
        }

        $db->prepareAndExecute(
            'INSERT INTO projects (client_id, title, description, start_date, end_date) VALUES (?,?,?,?,?)',
            [$clientId, $title, $description ?: null, $startDate ?: null, $endDate ?: null]
        );

        $message = 'Project created successfully.';
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
    }
}

$projects = $db->prepareAndExecute(
    'SELECT p.*, u.company_name FROM projects p JOIN users u ON u.id = p.client_id ORDER BY p.created_at DESC',
    []
)->fetchAll();

include __DIR__ . '/../src/header.php';
?>
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-semibold">Projects</h2>
        <p class="text-sm text-slate-400">Create and manage project portfolios for your clients.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 <?= strpos($message, 'Error:') === 0 ? 'bg-red-950 border-red-700 text-red-200' : 'bg-teal-900/30 border-teal-600 text-teal-200' ?> rounded text-sm"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="grid gap-6 lg:grid-cols-2 mb-8">
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
        <h3 class="text-lg font-semibold mb-4">Create new project</h3>
        <form method="POST" class="space-y-4">
            <?= $csrf->field() ?>
            <input type="hidden" name="create_project" value="1">
            <div>
                <label class="block text-sm text-slate-400">Client</label>
                <select name="client_id" required class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200">
                    <option value="">Select client</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?= $client['id'] ?>"><?= htmlspecialchars($client['company_name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm text-slate-400">Project Title</label>
                <input type="text" name="title" required class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200" />
            </div>
            <div>
                <label class="block text-sm text-slate-400">Description</label>
                <textarea name="description" rows="3" class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200"></textarea>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm text-slate-400">Start Date</label>
                    <input type="date" name="start_date" class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200" />
                </div>
                <div>
                    <label class="block text-sm text-slate-400">End Date</label>
                    <input type="date" name="end_date" class="mt-1 w-full rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-slate-200" />
                </div>
            </div>
            <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 rounded text-sm font-medium">Create project</button>
        </form>
    </div>
    <div class="bg-slate-800 rounded-lg border border-slate-700 p-6">
        <h3 class="text-lg font-semibold mb-4">Project summary</h3>
        <p class="text-sm text-slate-400">Projects let you group assignments, track milestones, and show executives a consolidated health view.</p>
    </div>
</div>

<div class="overflow-x-auto bg-slate-800 rounded-lg border border-slate-700">
    <table class="w-full text-sm">
        <thead class="text-slate-400 text-xs uppercase border-b border-slate-700">
            <tr>
                <th class="py-3 px-4 text-left">Client</th>
                <th class="px-4 text-left">Project</th>
                <th class="px-4 text-left">Status</th>
                <th class="px-4 text-left">Dates</th>
                <th class="px-4 text-left">Created</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($projects)): ?>
                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No projects yet.</td></tr>
            <?php else: ?>
                <?php foreach ($projects as $project): ?>
                    <tr class="border-b border-slate-700/50 hover:bg-slate-700/30">
                        <td class="py-3 px-4"><?= htmlspecialchars($project['company_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="px-4"><?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="px-4"><span class="px-2 py-1 rounded text-xs <?= $project['status'] === 'active' ? 'bg-emerald-900 text-emerald-300' : ($project['status'] === 'completed' ? 'bg-slate-700 text-slate-300' : 'bg-amber-900 text-amber-300') ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $project['status'])), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="px-4"><?= $project['start_date'] ?: 'N/A' ?> - <?= $project['end_date'] ?: 'N/A' ?></td>
                        <td class="px-4"><?= date('Y-m-d', strtotime($project['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../src/footer.php'; ?>
