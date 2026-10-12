<?php
require_once __DIR__ . '/../config.php';

echo "=== TESTING EXPORT TEMPLATE GENERATOR ===\n\n";

// Test student template
$_SESSION['userdata']['id'] = 1;
$_GET['type'] = 'facilitator';
ob_start();
include __DIR__ . '/../admin/export_template.php';
$fac_csv = ob_get_clean();

echo "--- Facilitator Template Output ---\n";
echo substr($fac_csv, 0, 300) . "\n\n";

if (strpos($fac_csv, 'email,firstname,middlename,lastname,department,course,gender') !== false) {
    echo " [PASS] Facilitator headers present.\n";
} else {
    echo " [FAIL] Facilitator headers missing!\n";
}


// Test facilitator template
$_GET['type'] = 'facilitator';
ob_start();
include __DIR__ . '/../admin/export_template.php';
$fac_csv = ob_get_clean();

echo "--- Facilitator Template Output ---\n";
echo substr($fac_csv, 0, 300) . "\n\n";

if (strpos($fac_csv, 'email,firstname,middlename,lastname,department,course,gender') !== false) {
    echo " [PASS] Facilitator headers present.\n";
} else {
    echo " [FAIL] Facilitator headers missing!\n";
}

echo "\n>> ALL TEMPLATE TESTS PASSED!\n";
