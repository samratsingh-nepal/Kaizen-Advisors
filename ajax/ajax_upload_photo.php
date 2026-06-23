<?php
require_once __DIR__ . '/../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

$auth = new Auth();
if (!$auth->isLoggedIn() || $auth->getRole() !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$csrf = new Csrf();
$input = json_decode(file_get_contents('php://input'), true);
$csrfToken = $input['_csrf_token'] ?? $_POST['_csrf_token'] ?? null;
try {
    $csrf->validate($csrfToken);
} catch (Exception $e) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$submissionId = isset($input['submission_id']) ? (int)$input['submission_id'] : (int)($_POST['submission_id'] ?? 0);
$fieldId = isset($input['field_id']) ? (int)$input['field_id'] : (isset($_POST['field_id']) ? (int)$_POST['field_id'] : null);

if ($submissionId <= 0 || empty($_FILES['photo'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Submission and photo are required.']);
    exit;
}

$uploadDir = __DIR__ . '/../uploads/submissions';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$uploadedFiles = [];
foreach ($_FILES['photo']['tmp_name'] as $index => $tmpName) {
    if (!is_uploaded_file($tmpName)) {
        continue;
    }

    $originalName = basename($_FILES['photo']['name'][$index]);
    $ext = pathinfo($originalName, PATHINFO_EXTENSION);
    $safeName = uniqid('sub_', true) . ($ext ? '.' . $ext : '');
    $destination = $uploadDir . '/' . $safeName;

    if (!move_uploaded_file($tmpName, $destination)) {
        continue;
    }

    $relativePath = 'uploads/submissions/' . $safeName;
    $db = Database::getInstance();
    $db->prepareAndExecute(
        'INSERT INTO submission_photos (submission_id, field_id, file_path, original_name) VALUES (?,?,?,?)',
        [$submissionId, $fieldId, $relativePath, $originalName]
    );

    $uploadedFiles[] = ['path' => $relativePath, 'name' => $originalName];
}

if (empty($uploadedFiles)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No photos were uploaded.']);
    exit;
}

echo json_encode(['success' => true, 'files' => $uploadedFiles]);
