<?php
define('DB_HOST',    'localhost');
define('DB_NAME',    'u477027099_ennkha_fms');
define('DB_USER',    'u477027099_ennkha_mnk');
define('DB_PASS',    'phNxy74Cl:');
define('JWT_SECRET', 'ennkha_jwt_secret_change_this_to_64_random_chars_before_production');
define('JWT_EXPIRY', 28800); // 8 hours
define('UPLOAD_PATH',   dirname(__DIR__, 2) . '/uploads/');
// Resolve uploads URL for both deployment modes:
// 1) domain.com/admin/...       => /admin/uploads/...
// 2) domain.com/... (admin root)=> /uploads/...
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$scriptDir  = rtrim(str_replace('\\', '/', dirname($scriptName ?: '/')), '/');

$basePath = '';
if ($scriptDir === '/backend') {
    $basePath = '';
} elseif (preg_match('#^(.*)/backend$#', $scriptDir, $m)) {
    $basePath = $m[1];
} elseif ($scriptDir !== '' && $scriptDir !== '/') {
    $basePath = $scriptDir;
}

define('UPLOAD_URL_PREFIX', ($basePath ?: '') . '/uploads/');
define('AES_KEY',    'ennkha_aes_key_32bytes_change!!'); // must be exactly 32 bytes
define('AES_IV',     'ennkha_iv_16byte');                // must be exactly 16 bytes
define('APP_ENV',    'development'); // change to 'production' on live server
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
