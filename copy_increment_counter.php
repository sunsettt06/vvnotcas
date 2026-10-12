<?php
require_once(__DIR__ . '/config.php');

header('Content-Type: application/json');

if (isset($_POST['id']) && is_numeric($_POST['id'])) {
    $id = intval($_POST['id']);
    $increment = isset($_POST['increment']) && is_numeric($_POST['increment']) ? intval($_POST['increment']) : 1;

    $qry = $conn->prepare("UPDATE `archive_list` SET `copy_click_counter` = COALESCE(`copy_click_counter`, 0) + ?, `click_counter` = COALESCE(`click_counter`, 0) + 1 WHERE id = ?");
    $qry->bind_param("ii", $increment, $id);

    if ($qry->execute()) {
        $check = $conn->query("SELECT copy_click_counter, click_counter FROM archive_list WHERE id = '{$id}'")->fetch_assoc();
        echo json_encode([
            'status' => 'success',
            'copy_count' => $check['copy_click_counter'] ?? 0,
            'click_count' => $check['click_counter'] ?? 0
        ]);
    } else {
        echo json_encode(['status' => 'error', 'error' => $conn->error]);
    }
    $qry->close();
} else {
    echo json_encode(['status' => 'error', 'error' => 'Invalid parameters']);
}
