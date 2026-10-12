<?php
defined('DS') ? null : define('DS', DIRECTORY_SEPARATOR);
defined('base_app') ? null : define('base_app', str_replace('\\', '/', __DIR__) . '/');

$dev_data = array(
    'id' => '-1',
    'firstname' => 'Roderick F.',
    'lastname' => 'Mayo',
    'username' => 'BSIS',
    'password' => '5da283a2d990e8d8512cf967df5bc0d0',
    'last_login' => '',
    'date_updated' => '',
    'date_added' => ''
);
defined('dev_data') ? null : define('dev_data', $dev_data);

defined('DB_SERVER') ? null : define('DB_SERVER', "localhost");
defined('DB_USERNAME') ? null : define('DB_USERNAME', "root");
defined('DB_PASSWORD') ? null : define('DB_PASSWORD', "");
defined('DB_NAME') ? null : define('DB_NAME', "vvnotcas");

$this_file = str_replace('\\', '/', __FILE__);
$doc_root = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/') : '';

if (!empty($doc_root) && strpos($this_file, $doc_root) === 0) {
    $base_url = str_replace(array($doc_root, "initialize.php"), '', $this_file);
    $base_url = '/' . ltrim(rtrim($base_url, '/') . '/', '/');
} else {
    $base_url = '/vvnotcas/';
}

defined('base_url') ? null : define('base_url', $base_url);
