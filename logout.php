<?php
require_once(__DIR__ . '/config.php');

// Fully terminate student & staff sessions to prevent orphaned or colliding credentials
$_settings->sess_des();

redirect('login.php');

