<?php
require_once __DIR__ . '/../config.php';
echo "--- facilitator_list columns ---\n";
$res = $conn->query("DESCRIBE facilitator_list");
while ($r = $res->fetch_assoc()) {
    echo $r['Field'] . ' | ' . $r['Type'] . ' | ' . ($r['Null'] ?? '') . ' | ' . ($r['Default'] ?? '') . "\n";
}

echo "\n--- departments ---\n";
$res4 = $conn->query("SELECT id, name FROM department_list");
while ($r = $res4->fetch_assoc()) {
    echo $r['id'] . ': ' . $r['name'] . "\n";
}
echo "\n--- courses ---\n";
$res5 = $conn->query("SELECT id, department_id, name FROM course_list");
while ($r = $res5->fetch_assoc()) {
    echo $r['id'] . ' (dept ' . $r['department_id'] . '): ' . $r['name'] . "\n";
}


