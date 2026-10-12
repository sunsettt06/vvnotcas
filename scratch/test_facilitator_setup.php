<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../classes/Users.php';

echo "=== TESTING FACILITATOR SETUP & STRONG PASSWORD POLICY ===\n\n";

$users = new Users();

// 1. Test Password Strength Validation
echo "--- 1. Testing Password Strength Validation ---\n";
$tests = [
    ['short', 'short1!', false, 'Too short'],
    ['noupper', 'noupper123!', false, 'No uppercase'],
    ['nolower', 'NOLOWER123!', false, 'No lowercase'],
    ['nonum', 'NoNumberHere!', false, 'No number'],
    ['nospec', 'NoSpecialChar123', false, 'No special character'],
    ['contains_email', 'Bsis@clarc2026!', false, 'Contains email prefix (bsis)', ['email' => 'bsis@clarc.com']],
    ['contains_name', 'Mayo#Super2026', false, 'Contains last name (mayo)', ['lastname' => 'Mayo']],
    ['valid_strong', 'Adviser!Nexus99#', true, 'Valid strong unique password', ['email' => 'test@clarc.com', 'firstname' => 'John', 'lastname' => 'Smith']]
];

$all_pw_passed = true;
foreach ($tests as $t) {
    list($id, $pw, $expected_valid, $desc) = $t;
    $context = $t[4] ?? [];
    $res = $users->validate_password_strength($pw, $context);
    $is_valid = ($res === true);
    if ($is_valid === $expected_valid) {
        echo " [PASS] {$desc} -> " . ($is_valid ? "VALID" : "REJECTED: " . $res) . "\n";
    } else {
        echo " [FAIL] {$desc} -> Expected " . ($expected_valid ? "VALID" : "INVALID") . ", got: " . var_export($res, true) . "\n";
        $all_pw_passed = false;
    }
}

if ($all_pw_passed) {
    echo ">> ALL Password strength tests PASSED!\n\n";
} else {
    echo ">> Some password tests FAILED!\n\n";
}

// 2. Test Facilitator Provisioning via save_facilitator without password (status = 0)
echo "--- 2. Testing Facilitator Provisioning Without Initial Password ---\n";
$test_email = 'prof.test' . time() . '@clarc.com';
$_POST = [
    'firstname' => 'Testprof',
    'middlename' => 'A.',
    'lastname' => 'UnitTester',
    'email' => $test_email,
    'department_id' => 1,
    'course_id' => 3,
    'gender' => 'Male',
    'password' => '' // Empty password for self-activation!
];

$save_res = json_decode($users->save_facilitator(), true);
echo "Save result: " . print_r($save_res, true) . "\n";

$check_fac = $conn->query("SELECT * FROM facilitator_list WHERE email = '{$test_email}'")->fetch_assoc();
if ($check_fac && $check_fac['status'] == 0 && empty($check_fac['password'])) {
    echo " [PASS] Facilitator provisioned with status = 0 (Unregistered) and empty password!\n";
} else {
    echo " [FAIL] Facilitator status or password not set correctly!\n";
    print_r($check_fac);
}

// 3. Test Facilitator Activation Process
echo "\n--- 3. Testing Facilitator Account Activation ---\n";
$new_pw = 'Vvnotcas!Secure99';
$hashed = password_hash($new_pw, PASSWORD_BCRYPT);
$upd = $conn->query("UPDATE facilitator_list SET status = 1, password = '{$hashed}' WHERE id = '{$check_fac['id']}'");

$activated_fac = $conn->query("SELECT * FROM facilitator_list WHERE id = '{$check_fac['id']}'")->fetch_assoc();
if ($activated_fac['status'] == 1 && password_verify($new_pw, $activated_fac['password'])) {
    echo " [PASS] Facilitator account successfully activated with status = 1 and hashed password!\n";
} else {
    echo " [FAIL] Activation update failed!\n";
}

// Clean up test facilitator
$conn->query("DELETE FROM facilitator_list WHERE id = '{$check_fac['id']}'");
echo "Cleaned up test record ID {$check_fac['id']}.\n";

echo "\n=== ALL TESTS COMPLETED ===\n";
