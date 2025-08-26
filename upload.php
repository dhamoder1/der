<?php
// upload.php - Handles image uploads for pets
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['ok' => false, 'error' => 'No file uploaded or upload error']);
    exit;
}

// Validate type & size
$f = $_FILES['image'];
if ($f['size'] > MAX_FILE_SIZE) {
    echo json_encode(['ok' => false, 'error' => 'File too large']);
    exit;
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $f['tmp_name']);
finfo_close($finfo);

if (!in_array($mime, ALLOWED_TYPES)) {
    echo json_encode(['ok' => false, 'error' => 'Unsupported file type']);
    exit;
}

// Ensure upload dir exists
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

$ext = pathinfo($f['name'], PATHINFO_EXTENSION) ?: 'jpg';
$basename = bin2hex(random_bytes(8)) . '.' . $ext;
$dest = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $basename;

if (!move_uploaded_file($f['tmp_name'], $dest)) {
    echo json_encode(['ok' => false, 'error' => 'Failed to move file']);
    exit;
}

echo json_encode(['ok' => true, 'path' => $dest, 'filename' => $basename]);
