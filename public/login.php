<?php
require_once __DIR__ . '/../src/bootstrap.php';

$auth = new Auth();
if ($auth->isLoggedIn()) {
    header('Location: index.php?route=' . $auth->getRole() . '_dashboard');
    exit;
}

$csrf = new Csrf();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $csrf->validate();
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        if ($auth->login($email, $password)) {
            header('Location: ' . BASE_URL . '/index.php?route=' . $auth->getRole() . '_dashboard');
            exit;
        }
        $error = 'Invalid email or password.';
    } catch (RuntimeException $e) {
        $error = 'Security validation failed.';
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/../src/public_header.php';
?>
<div class="min-h-screen flex items-center justify-center bg-slate-950 px-4">
    <div class="max-w-md w-full bg-slate-900 rounded-lg shadow-xl p-8 border border-slate-700">
        <h2 class="text-2xl font-bold text-white text-center">Lean & QMS Platform</h2>
        <p class="text-slate-400 text-center text-sm mt-1">Sign in to your account</p>
        <?php if ($error): ?>
            <div class="mt-4 p-3 bg-red-950 border border-red-700 text-red-200 rounded text-sm"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" class="mt-6 space-y-4">
            <?= $csrf->field() ?>
            <div>
                <label class="block text-sm font-medium text-slate-300">Email</label>
                <input type="email" name="email" required class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 focus:ring-2 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300">Password</label>
                <input type="password" name="password" required class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 focus:ring-2 focus:ring-teal-500">
            </div>
            <button type="submit" class="w-full bg-teal-600 hover:bg-teal-500 text-white font-medium py-2 px-4 rounded-lg transition">Sign In</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../src/footer.php'; ?>