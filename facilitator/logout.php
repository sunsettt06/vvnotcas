<?php
require_once(dirname(__DIR__) . '/config.php');

if (isset($_SESSION['userdata'])) {
    unset($_SESSION['userdata']);
}

redirect('facilitator/login.php');
