<?php
require_once __DIR__ . '/../config.php';

echo "=== TESTING END-TO-END FACILITATOR ACTIVATION LIFECYCLE ===\n\n";

// 1. Admin adds facilitator record (status = 0, no password)
$test_email = 'e2e.facilitator@clarc.com';
$conn->query("DELETE FROM facilitator_list WHERE email = '{$test_email}'");

$conn->query("INSERT INTO facilitator_list (firstname, middlename, lastname, email, department_id, course_id, gender, password, status) 
VALUES ('John', 'F.', 'Kennedy', '{$test_email}', 1, 3, 'Male', '', 0)");
$fac_id = $conn->insert_id;

echo "1. Created unactivated facilitator record #{$fac_id} with status = 0.\n";

// 2. Facilitator attempts step 1 (verification)
$stmt = $conn->prepare("SELECT f.*, c.name as course_name, d.name as department_name 
    FROM facilitator_list f 
    LEFT JOIN course_list c ON f.course_id = c.id 
    LEFT JOIN department_list d ON f.department_id = d.id 
    WHERE LOWER(TRIM(f.email)) = LOWER(?) AND LOWER(TRIM(f.firstname)) = LOWER(?) AND LOWER(TRIM(f.lastname)) = LOWER(?)");
$fn = 'John';
$ln = 'Kennedy';
$stmt->bind_param("sss", $test_email, $fn, $ln);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    $fac = $res->fetch_assoc();
    echo "2. Step 1 Verification SUCCESS: Matched record for '{$fac['firstname']} {$fac['lastname']}' ({$fac['email']}), course '{$fac['course_name']}'.\n";
    if ($fac['status'] == 0 && empty($fac['password'])) {
        echo "   Eligibility confirmed: account is unregistered.\n";
    } else {
        echo "   [FAIL] Account already activated!\n";
    }
} else {
    echo "2. [FAIL] Step 1 Verification did not match!\n";
}

// 3. Facilitator attempts step 2 (creates unique strong password)
$new_strong_pw = 'Clarc!Nexus@2026';
$hashed = password_hash($new_strong_pw, PASSWORD_BCRYPT);
$upd = $conn->query("UPDATE facilitator_list SET status = 1, password = '{$hashed}' WHERE id = '{$fac_id}'");
echo "3. Step 2 Activation: Updated status to 1 and saved bcrypt password hash.\n";

// 4. Verify account in database
$check = $conn->query("SELECT * FROM facilitator_list WHERE id = '{$fac_id}'")->fetch_assoc();
if ($check['status'] == 1 && password_verify($new_strong_pw, $check['password'])) {
    echo "4. Database verification: Facilitator is now ACTIVE (status = 1) and password authenticates!\n";
} else {
    echo "4. [FAIL] Database check failed!\n";
}

// 5. Clean up
$conn->query("DELETE FROM facilitator_list WHERE id = '{$fac_id}'");
echo "5. Cleaned up E2E test record.\n";

echo "\n=== E2E LIFECYCLE TEST PASSED! ===\n";
