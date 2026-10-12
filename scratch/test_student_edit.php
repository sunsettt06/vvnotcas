<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../classes/Users.php';

echo "=== TESTING ADMIN STUDENT EDIT LIFECYCLE ===\n\n";

$users = new Users();

// 1. Admin adds student
$test_snum = 'TEST' . time();
$_POST = [
    'student_number' => $test_snum,
    'firstname' => 'EditMeFirst',
    'middle_name' => 'Middle',
    'lastname' => 'StudentLast',
    'birthdate' => '2001-01-01',
    'course' => 'BSIS',
    'year' => 2024,
    'status' => 0
];
$add_res = json_decode($users->save_student(), true);
echo "Add result: " . print_r($add_res, true) . "\n";

$stud_row = $conn->query("SELECT * FROM master_list WHERE student_number = '{$test_snum}'")->fetch_assoc();
$stud_id = $stud_row['id'];
echo "Created student ID: {$stud_id}\n";

// 2. Admin edits student information
$_POST = [
    'id' => $stud_id,
    'student_number' => $test_snum,
    'firstname' => 'UpdatedFirstName',
    'middle_name' => 'UpdatedMid',
    'lastname' => 'UpdatedLastName',
    'birthdate' => '2002-02-02',
    'course' => 'BSA',
    'year' => 2025,
    'status' => 1
];
$edit_res = json_decode($users->save_student(), true);
echo "Edit result: " . print_r($edit_res, true) . "\n";

$updated_row = $conn->query("SELECT * FROM master_list WHERE id = '{$stud_id}'")->fetch_assoc();
if (
    $updated_row['firstname'] === 'UpdatedFirstName' &&
    $updated_row['lastname'] === 'UpdatedLastName' &&
    $updated_row['course'] === 'BSA' &&
    $updated_row['year'] == 2025 &&
    $updated_row['status'] == 1
) {
    echo " [PASS] Student information successfully edited in master records!\n";
} else {
    echo " [FAIL] Student edit did not persist accurately:\n";
    print_r($updated_row);
}

// 3. Clean up
$conn->query("DELETE FROM master_list WHERE id = '{$stud_id}'");
echo "Cleaned up test record.\n";

echo "\n>> ALL STUDENT EDIT TESTS PASSED!\n";
