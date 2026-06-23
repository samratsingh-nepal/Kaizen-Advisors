<?php
$auth     = new Auth();
$user     = $auth->getUser();
$role     = $user['role'] ?? '';
$current  = $_SERVER['REQUEST_URI'];
?>
<nav class="bg-slate-900 border-b border-slate-800 sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-14">

            <!-- Logo -->
            <a href="<?= BASE_URL ?>/index.php?route=<?= $role ?>_dashboard" class="flex items-center gap-2">
                <div class="w-7 h-7 rounded bg-gradient-to-br from-teal-500 to-teal-600 flex items-center justify-center">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
                <span class="font-semibold text-sm text-white tracking-tight">Lean<span class="text-teal-400">&</span>QMS</span>
            </a>

            <!-- Desktop nav links -->
            <div class="hidden md:flex items-center gap-1">
                <?php if ($role === 'admin'): ?>
                    <?php
                    $adminLinks = [
                        ['route'=>'admin_dashboard',  'label'=>'Dashboard'],
                        ['route'=>'admin_clients',     'label'=>'Clients'],
                        ['route'=>'admin_forms',       'label'=>'Forms'],
                        ['route'=>'admin_projects',    'label'=>'Projects'],
                    ];
                    foreach ($adminLinks as $link):
                        $active = str_contains($current, 'route=' . $link['route']) ? 'text-teal-400 bg-slate-800' : 'text-slate-400 hover:text-white hover:bg-slate-800';
                    ?>
                    <a href="<?= BASE_URL ?>/index.php?route=<?= $link['route'] ?>"
                       class="px-3 py-1.5 rounded text-xs font-medium transition-colors <?= $active ?>">
                        <?= $link['label'] ?>
                    </a>
                    <?php endforeach; ?>
                <?php elseif ($role === 'client'): ?>
                    <?php
                    $clientLinks = [
                        ['route'=>'client_dashboard', 'label'=>'Dashboard'],
                        ['route'=>'client_reports',   'label'=>'Reports'],
                    ];
                    foreach ($clientLinks as $link):
                        $active = str_contains($current, 'route=' . $link['route']) ? 'text-teal-400 bg-slate-800' : 'text-slate-400 hover:text-white hover:bg-slate-800';
                    ?>
                    <a href="<?= BASE_URL ?>/index.php?route=<?= $link['route'] ?>"
                       class="px-3 py-1.5 rounded text-xs font-medium transition-colors <?= $active ?>">
                        <?= $link['label'] ?>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Right: user info + logout -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex flex-col items-end">
                    <span class="text-xs font-medium text-slate-200"><?= htmlspecialchars($user['company_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-xs text-teal-500 uppercase tracking-widest"><?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <a href="<?= BASE_URL ?>/logout.php"
                   class="text-xs px-3 py-1.5 rounded border border-slate-700 text-slate-400 hover:text-white hover:border-slate-500 transition-colors">
                    Sign out
                </a>
            </div>
        </div>
    </div>
</nav>