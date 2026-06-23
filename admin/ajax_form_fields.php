<?php
require_once __DIR__ . '/../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

$auth = new Auth();
if (!$auth->isLoggedIn() || $auth->getRole() !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? null;
$db = Database::getInstance();
$csrf = new Csrf();
try {
    $csrf->validate($input['_csrf_token'] ?? null);
} catch (Exception $e) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

if ($action === 'delete') {
    $fieldId = (int)($input['field_id'] ?? 0);
    if ($fieldId <= 0) {
        throw new RuntimeException('Invalid field ID.');
    }
    $db->prepareAndExecute('DELETE FROM form_fields WHERE id = ?', [$fieldId]);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'reorder') {
    $fields = $input['fields'] ?? [];
    if (!is_array($fields)) {
        throw new RuntimeException('Invalid payload.');
    }
    foreach ($fields as $item) {
        $fieldId = (int)($item['field_id'] ?? 0);
        $order = (int)($item['order'] ?? 0);
        if ($fieldId > 0) {
            $db->prepareAndExecute('UPDATE form_fields SET field_order = ? WHERE id = ?', [$order, $fieldId]);
        }
    }
    echo json_encode(['success' => true]);
    exit;
}

throw new RuntimeException('Unknown action.');
