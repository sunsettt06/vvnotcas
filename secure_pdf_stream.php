<?php
require_once('config.php');

// Validate archive ID
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || $_GET['id'] <= 0) {
    http_response_code(400);
    exit('Invalid manuscript request.');
}

$id = intval($_GET['id']);

// Determine session and security clearance
$is_admin = isset($_SESSION['userdata']['login_type']) && $_SESSION['userdata']['login_type'] == 1;
$is_student = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
$is_staff = (isset($_SESSION['userdata']['login_type']) && in_array($_SESSION['userdata']['login_type'], [1, 2])) 
         || (isset($_SESSION['userdata']['id']) && !empty($_SESSION['userdata']['id']));

$is_demo_active = isset($_SESSION['demo_security_mode']);
if ($is_demo_active) {
    $security_mode = $_SESSION['demo_security_mode'] ?? '1';
    $can_view_archive = ($security_mode === '5');
} else {
    $db_mode = $_settings->info('archive_security_mode');
    $security_mode = (!empty($db_mode) && in_array($db_mode, ['1', '2', '3', '4', '5'])) ? $db_mode : '1';
    $can_view_archive = ($security_mode === '5' || $is_student || $is_staff);
}

if (!$can_view_archive) {
    http_response_code(403);
    exit('Access restricted. Please sign in to consult this academic study.');
}

// Fetch document path from database
$stmt = $conn->prepare("SELECT document_path, delete_flag FROM archive_list WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows <= 0) {
    $stmt->close();
    http_response_code(404);
    exit('Manuscript record not found.');
}

$archive = $res->fetch_assoc();
$stmt->close();

if (!empty($archive['delete_flag']) && $archive['delete_flag'] == 1 && !$is_admin) {
    http_response_code(403);
    exit('This document is currently archived in the trash bin.');
}

$pdf_path = !empty($archive['document_path']) ? explode('?', $archive['document_path'])[0] : '';
$full_path = base_app . $pdf_path;

if (empty($pdf_path) || !is_file($full_path)) {
    http_response_code(404);
    exit('Physical document file not found on repository storage.');
}

// Clear output buffers to prevent binary corruption
if (ob_get_level()) {
    ob_end_clean();
}

// Set restrictive headers
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="manuscript_' . $id . '.pdf"');
header('Content-Length: ' . filesize($full_path));
header('Cache-Control: private, no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

readfile($full_path);
exit;
