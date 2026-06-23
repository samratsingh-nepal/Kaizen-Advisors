<?php
require_once __DIR__ . '/../src/bootstrap.php';
$auth = new Auth();
$auth->requireAdmin();
$pageTitle = 'Manage Clients';

$db = Database::getInstance();
$csrf = new Csrf();
$message = '';

// Handle add client
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_client'])) {
    try {
        $csrf->validate();
        $company = trim($_POST['company_name']);
        $email = trim($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $db->prepareAndExecute(
            'INSERT INTO users (company_name, email, password_hash, role) VALUES (?,?,?,?)',
            [$company, $email, $password, 'client']
        );
        $message = 'Client added successfully.';
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
    }
}

$clients = $db->prepareAndExecute("SELECT id, company_name, email, is_active, created_at FROM users WHERE role='client' ORDER BY company_name")->fetchAll();

include __DIR__ . '/../src/header.php';
?>
<div class="flex justify-between items-center mb-4">
    <h2 class="text-xl font-semibold">Clients</h2>
    <button onclick="openModal('addClientModal')" class="bg-teal-600 hover:bg-teal-500 px-4 py-2 rounded text-sm font-medium transition">+ Add Client</button>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 bg-teal-900/30 border border-teal-600 text-teal-200 rounded text-sm"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="overflow-x-auto bg-slate-800 rounded-lg border border-slate-700">
    <table class="w-full text-sm">
        <thead class="text-slate-400 text-xs uppercase border-b border-slate-700">
            <tr><th class="py-3 px-4 text-left">Company</th><th class="px-4 text-left">Email</th><th class="px-4 text-left">Status</th><th class="px-4 text-left">Joined</th></tr>
        </thead>
        <tbody>
            <?php foreach ($clients as $c): ?>
                <tr class="border-b border-slate-700/50 hover:bg-slate-700/30">
                    <td class="py-3 px-4"><?= htmlspecialchars($c['company_name']) ?></td>
                    <td class="px-4"><?= htmlspecialchars($c['email']) ?></td>
                    <td class="px-4"><span class="px-2 py-0.5 rounded text-xs <?= $c['is_active'] ? 'bg-green-900 text-green-300' : 'bg-red-900 text-red-300' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td class="px-4"><?= date('Y-m-d', strtotime($c['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Client Modal -->
<div id="addClientModal" class="modal-backdrop hidden fixed inset-0 bg-black/60 flex items-center justify-center" onclick="if(event.target===this) closeModal('addClientModal')">
    <div class="bg-slate-800 rounded-lg w-full max-w-md p-6 border border-slate-600">
        <h3 class="text-lg font-semibold mb-4">Add New Client</h3>
        <form method="POST">
            <?= $csrf->field() ?>
            <input type="hidden" name="add_client" value="1">
            <div class="space-y-3">
                <div><label class="block text-sm text-slate-400">Company Name</label><input type="text" name="company_name" required class="w-full bg-slate-700 border border-slate-600 rounded px-3 py-2 text-slate-200"></div>
                <div><label class="block text-sm text-slate-400">Email</label><input type="email" name="email" required class="w-full bg-slate-700 border border-slate-600 rounded px-3 py-2 text-slate-200"></div>
                <div><label class="block text-sm text-slate-400">Password</label><input type="password" name="password" required class="w-full bg-slate-700 border border-slate-600 rounded px-3 py-2 text-slate-200"></div>
                <div class="flex justify-end gap-3 mt-4">
                    <button type="button" onclick="closeModal('addClientModal')" class="px-4 py-2 bg-slate-700 rounded text-sm">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-teal-600 rounded text-sm font-medium">Add Client</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../src/footer.php'; ?>