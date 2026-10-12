<?php
ob_start();
ini_set('date.timezone', 'Asia/Manila');
date_default_timezone_set('Asia/Manila');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/initialize.php');
require_once(__DIR__ . '/classes/DBConnection.php');
require_once(__DIR__ . '/classes/SystemSettings.php');
require_once(__DIR__ . '/classes/Captcha.php');

$db = new DBConnection();
$conn = $db->conn;

function redirect($url = '') {
    if (!empty($url)) {
        echo '<script>location.href="' . base_url . $url . '"</script>';
        exit;
    }
}

function validate_image($file) {
    if (!empty($file)) {
        $ex = explode('?', $file);
        $clean_file = $ex[0];
        $param = isset($ex[1]) ? '?' . $ex[1] : '';
        if (is_file(base_app . $clean_file)) {
            return base_url . $clean_file . $param;
        }
    }
    return base_url . 'uploads/cover.png';
}

function isMobileDevice() {
    $aMobileUA = array(
        '/iphone/i' => 'iPhone',
        '/ipod/i' => 'iPod',
        '/ipad/i' => 'iPad',
        '/android/i' => 'Android',
        '/blackberry/i' => 'BlackBerry',
        '/webos/i' => 'Mobile'
    );
    foreach ($aMobileUA as $sMobileKey => $sMobileOS) {
        if (isset($_SERVER['HTTP_USER_AGENT']) && preg_match($sMobileKey, $_SERVER['HTTP_USER_AGENT'])) {
            return true;
        }
    }
    return false;
}
