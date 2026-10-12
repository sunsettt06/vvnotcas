<?php
// Buffer output of login.php GET request
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
include(__DIR__ . '/../login.php');
$loginHtml = ob_get_clean();

echo "Checking login.php rendering:\n";
assert(strpos($loginHtml, 'captcha_wrap_login') !== false, "login.php should render captcha widget");
assert(strpos($loginHtml, 'Security Verification') !== false, "login.php should have Security Verification header");
echo " - login.php: PASS\n\n";

// Buffer output of student_register.php GET request
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
include(__DIR__ . '/../student_register.php');
$studentHtml = ob_get_clean();

echo "Checking student_register.php rendering:\n";
assert(strpos($studentHtml, 'captcha_wrap_student_reg_1') !== false, "student_register.php step 1 should render captcha widget");
echo " - student_register.php: PASS\n\n";

// Buffer output of facilitator_register.php GET request
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
include(__DIR__ . '/../facilitator_register.php');
$facHtml = ob_get_clean();

echo "Checking facilitator_register.php rendering:\n";
assert(strpos($facHtml, 'captcha_wrap_fac_reg_1') !== false, "facilitator_register.php step 1 should render captcha widget");
echo " - facilitator_register.php: PASS\n\n";

echo "ALL PAGE RENDERING CHECKS PASSED!\n";
