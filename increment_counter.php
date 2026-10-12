<?php
require_once(__DIR__ . '/config.php');

header('Content-Type: application/json');

if (isset($_POST['id']) && is_numeric($_POST['id'])) {
    $id = intval($_POST['id']);
    $qry = $conn->query("UPDATE `archive_list` SET `click_counter` = COALESCE(`click_counter`, 0) + 1 WHERE id = '{$id}'");
    if ($qry) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'error' => $conn->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'error' => 'Invalid ID']);
}
