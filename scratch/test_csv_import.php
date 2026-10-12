<?php
require_once __DIR__ . '/../config.php';

echo "=== TESTING CSV IMPORT PARSER FOR FACILITATORS ===\n\n";

// Create temporary CSV
$csv_content = <<<CSV
email,firstname,middlename,lastname,department,course,gender
csv.test1@clarc.com,Alpha,T.,Facilitator,Department of Information Systems,BSIS,Male
csv.test2@clarc.com,Beta,,Instructor,Education Department,BSED - English,Female
CSV;

$tmp_file = __DIR__ . '/test_import.csv';
file_put_contents($tmp_file, $csv_content);

$handle = fopen($tmp_file, "r");
$imported = 0;
$row_idx = 0;
$header_map = [];

// Preload departments and courses for fast matching
$dept_map = [];
$dept_res = $conn->query("SELECT id, name FROM department_list");
while ($dr = $dept_res->fetch_assoc()) {
    $dept_map[strtolower(trim($dr['name']))] = intval($dr['id']);
    $dept_map[strval($dr['id'])] = intval($dr['id']);
}

$course_map = [];
$course_dept_map = [];
$course_res = $conn->query("SELECT id, department_id, name FROM course_list");
while ($cr = $course_res->fetch_assoc()) {
    $course_map[strtolower(trim($cr['name']))] = intval($cr['id']);
    $course_map[strval($cr['id'])] = intval($cr['id']);
    $course_dept_map[intval($cr['id'])] = intval($cr['department_id']);
}

$imported_ids = [];

while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
    $row_idx++;
    if ($row_idx == 1 && isset($data[0])) {
        $data[0] = preg_replace('/[\xEF\xBB\xBF]/', '', $data[0]);
    }

    if ($row_idx == 1) {
        $lowered = array_map(function($v) { return strtolower(trim($v)); }, $data);
        if (in_array('email', $lowered) || in_array('firstname', $lowered) || in_array('username', $lowered)) {
            foreach ($lowered as $idx => $col_name) {
                $col_clean = str_replace([' ', '_', '-'], '', $col_name);
                $header_map[$col_clean] = $idx;
            }
            continue;
        }
    }

    if (empty(array_filter($data))) continue;

    $email = trim($data[$header_map['email'] ?? 0] ?? '');
    $fn = trim($data[$header_map['firstname'] ?? 1] ?? '');
    $mn = trim($data[$header_map['middlename'] ?? 2] ?? '');
    $ln = trim($data[$header_map['lastname'] ?? 3] ?? '');
    $dept_val = trim($data[$header_map['department'] ?? 4] ?? '');
    $course_val = trim($data[$header_map['course'] ?? 5] ?? '');
    $gender = trim($data[$header_map['gender'] ?? 6] ?? 'Unspecified');

    $course_id = 0;
    $c_key = strtolower($course_val);
    if (isset($course_map[$c_key])) {
        $course_id = $course_map[$c_key];
    } else {
        foreach ($course_map as $cname => $cid) {
            if (!is_numeric($cname) && !empty($c_key) && (strpos($cname, $c_key) !== false || strpos($c_key, $cname) !== false)) {
                $course_id = $cid;
                break;
            }
        }
    }

    $department_id = 0;
    $d_key = strtolower($dept_val);
    if (isset($dept_map[$d_key])) {
        $department_id = $dept_map[$d_key];
    } elseif ($course_id > 0 && isset($course_dept_map[$course_id])) {
        $department_id = $course_dept_map[$course_id];
    }

    $g_clean = ucfirst(strtolower($gender));
    $gender = in_array($g_clean, ['Male', 'Female']) ? $g_clean : 'Unspecified';

    $chk = $conn->prepare("SELECT id FROM facilitator_list WHERE LOWER(email) = LOWER(?)");
    $chk->bind_param("s", $email);
    $chk->execute();
    $chk_res = $chk->get_result();
    if ($chk_res->num_rows == 0) {
        $ins = $conn->prepare("INSERT INTO facilitator_list (firstname, middlename, lastname, email, department_id, course_id, gender, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, '', 0)");
        $ins->bind_param("ssssiis", $fn, $mn, $ln, $email, $department_id, $course_id, $gender);
        if ($ins->execute()) {
            $imported++;
            $imported_ids[] = $conn->insert_id;
        }
        $ins->close();
    }
    $chk->close();
}
fclose($handle);
unlink($tmp_file);

echo "Imported count: {$imported}\n";
foreach ($imported_ids as $id) {
    $row = $conn->query("SELECT * FROM facilitator_list WHERE id = '{$id}'")->fetch_assoc();
    echo "Record #{$id}: {$row['firstname']} {$row['lastname']} | {$row['email']} | Dept: {$row['department_id']} | Course: {$row['course_id']} | Status: {$row['status']} (password: '{$row['password']}')\n";
    // Clean up
    $conn->query("DELETE FROM facilitator_list WHERE id = '{$id}'");
}

if ($imported === 2) {
    echo ">> CSV Import test PASSED!\n";
} else {
    echo ">> CSV Import test FAILED!\n";
}
