<?php
require_once(__DIR__ . '/config.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$valid_keys = ['team', 'trisha', 'carlo', 'christian', 'adviser'];
$member_key = isset($_POST['member_key']) ? trim(strtolower($_POST['member_key'])) : '';

if (!in_array($member_key, $valid_keys)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid member identifier.']);
    exit;
}

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['status' => 'error', 'message' => 'No image file uploaded or upload error encountered.']);
    exit;
}

$file = $_FILES['photo'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowed_mimes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

if (!array_key_exists($mime, $allowed_mimes)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid image format. Allowed formats: JPG, PNG, WEBP.']);
    exit;
}

$ext = $allowed_mimes[$mime];
$target_dir = __DIR__ . '/uploads/developers/';
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

$filename = "dev_{$member_key}_" . time() . ".{$ext}";
$target_file = $target_dir . $filename;
$relative_path = "uploads/developers/" . $filename;

if (move_uploaded_file($file['tmp_name'], $target_file)) {
    // Save to system_info table
    $meta_field = "dev_photo_{$member_key}";
    $clean_path = $conn->real_escape_string($relative_path);
    
    $chk = $conn->query("SELECT id FROM system_info WHERE meta_field = '{$meta_field}'");
    if ($chk && $chk->num_rows > 0) {
        $conn->query("UPDATE system_info SET meta_value = '{$clean_path}' WHERE meta_field = '{$meta_field}'");
    } else {
        $conn->query("INSERT INTO system_info (meta_field, meta_value) VALUES ('{$meta_field}', '{$clean_path}')");
    }

    if (isset($_SESSION['system_info'])) {
        $_SESSION['system_info'][$meta_field] = $relative_path;
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Photo updated successfully!',
        'path' => $relative_path,
        'full_url' => base_url . $relative_path . '?v=' . time()
    ]);
    exit;
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save uploaded file.']);
    exit;
}
