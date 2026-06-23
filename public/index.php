<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$route = $_GET['route'] ?? 'login';

// Route map: route => file path
$routes = [
    // Admin
    'admin_dashboard'   => __DIR__ . '/../admin/dashboard.php',
    'admin_clients'     => __DIR__ . '/../admin/clients.php',
    'admin_forms'       => __DIR__ . '/../admin/forms.php',
    'admin_form_edit'   => __DIR__ . '/../admin/form_edit.php',
    'admin_projects'    => __DIR__ . '/../admin/projects.php',
    'ajax_upload_photo' => __DIR__ . '/../ajax/ajax_upload_photo.php',

    // Client
    'client_dashboard'  => __DIR__ . '/../client/dashboard.php',
    'client_audit_fill' => __DIR__ . '/../client/audit_fill.php',
    'client_reports'    => __DIR__ . '/../client/reports.php',

    // Public
    'login'             => __DIR__ . '/login.php',
];

// Special: auto-redirect logged in users
$auth = new Auth();
if (in_array($route, ['login', '']) && $auth->isLoggedIn()) {
    $role = $auth->getRole();
    header('Location: ' . BASE_URL . '/index.php?route=' . $role . '_dashboard');
    exit;
}

if (!array_key_exists($route, $routes)) {
    http_response_code(404);
    echo '<h1 style="color:#fff;background:#0f172a;padding:40px;font-family:sans-serif;">404 – Page not found</h1>';
    exit;
}

$file = $routes[$route];
if (!file_exists($file)) {
    http_response_code(500);
    echo '<h1 style="color:#fff;background:#0f172a;padding:40px;font-family:sans-serif;">500 – Route file missing</h1>';
    exit;
}

require $file;