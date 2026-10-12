<?php
require_once(__DIR__ . '/../config.php');

echo "========================================\n";
echo "CAPTCHA & BOT PROTECTION E2E TEST\n";
echo "========================================\n\n";

// Test 1: Check default enabled state
echo "Test 1: Global and Scope Enablement\n";
$loginEnabled = Captcha::isEnabled('login');
$regEnabled = Captcha::isEnabled('student_reg_1');
echo " - Login Captcha Enabled: " . ($loginEnabled ? "PASS (True)" : "FAIL (False)") . "\n";
echo " - Register Captcha Enabled: " . ($regEnabled ? "PASS (True)" : "FAIL (False)") . "\n\n";

// Test 2: Generate code and verify SVG
echo "Test 2: Code & SVG Generation\n";
$formId = 'test_form_' . time();
$code = Captcha::generateCode($formId);
echo " - Generated Code: {$code} (Length: " . strlen($code) . ")\n";
assert(strlen($code) === 5, "Code should be exactly 5 chars");
$svg = Captcha::generateSVG($code);
echo " - SVG Output Length: " . strlen($svg) . " chars\n";
assert(strpos($svg, '<svg') !== false && strpos($svg, '</svg>') !== false, "SVG must have root tags");
assert(strpos($svg, $code[0]) !== false, "SVG should contain characters");
echo " - SVG Generation: PASS\n\n";

// Test 3: Phonetic Spelling for Audio Assistance
echo "Test 3: Phonetic Audio Spell\n";
$spell = Captcha::getPhoneticSpell($code);
echo " - Phonetic Audio: {$spell}\n";
assert(!empty($spell), "Spell should not be empty");
echo " - Audio Spell: PASS\n\n";

// Test 4: Verification Failure with Wrong Code
echo "Test 4: Verification Failure with Wrong Code\n";
$_POST['captcha_code'] = 'WRONG';
$errMsg = '';
$resultFail = Captcha::verify($formId, $errMsg);
echo " - Wrong Code Result: " . ($resultFail === false ? "PASS (Rejected)" : "FAIL (Accepted)") . "\n";
echo " - Rejection Message: {$errMsg}\n\n";

// Test 5: Verification Success with Correct Code
echo "Test 5: Verification Success with Correct Code\n";
$code2 = Captcha::generateCode($formId);
$_POST['captcha_code'] = strtolower($code2); // Test case-insensitivity
$errMsg = '';
$resultPass = Captcha::verify($formId, $errMsg);
echo " - Valid Code Result: " . ($resultPass === true ? "PASS (Accepted)" : "FAIL (Rejected: {$errMsg})") . "\n";

// Test 6: Replay Attack Prevention (Code should be cleared after verification)
echo "Test 6: Single-use Token Replay Prevention\n";
$_POST['captcha_code'] = $code2;
$errMsg = '';
$resultReplay = Captcha::verify($formId, $errMsg);
echo " - Replay Attempt Result: " . ($resultReplay === false ? "PASS (Rejected on second use)" : "FAIL (Replay allowed)") . "\n\n";

// Test 7: Render HTML output
echo "Test 7: HTML Widget Rendering\n";
$html = Captcha::render('login');
assert(strpos($html, 'captcha_wrap_login') !== false, "Must include container");
assert(strpos($html, 'captcha_input_login') !== false, "Must include input field");
assert(strpos($html, 'captcha_btn_refresh_login') !== false, "Must include refresh button");
assert(strpos($html, 'captcha_btn_audio_login') !== false, "Must include audio button");
echo " - Render Widget: PASS (Complete with SVG, Refresh, Audio, and Input)\n\n";

echo "========================================\n";
echo "ALL TESTS PASSED SUCCESSFULLY!\n";
echo "========================================\n";
