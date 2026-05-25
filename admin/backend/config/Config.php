<?php
define('DB_HOST',    'localhost');
define('DB_NAME',    'u477027099_ennkha_fms');
define('DB_USER',    'u477027099_ennkha_mnk');
define('DB_PASS',    'phNxy74Cl:');
define('JWT_SECRET', 'ennkha_jwt_secret_change_this_to_64_random_chars_before_production');
define('JWT_EXPIRY', 28800); // 8 hours
define('UPLOAD_PATH',   dirname(__DIR__, 2) . '/uploads/');
// Resolve /admin base path dynamically so uploads work from subfolders in shared hosting.
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$adminBase  = '/admin';
if ($scriptName && preg_match('#^(.*?/admin)(?:/backend/index\.php)?$#', $scriptName, $m)) {
    $adminBase = $m[1];
}
define('UPLOAD_URL_PREFIX', rtrim($adminBase, '/') . '/uploads/');
define('AES_KEY',    'ennkha_aes_key_32bytes_change!!'); // must be exactly 32 bytes
define('AES_IV',     'ennkha_iv_16byte');                // must be exactly 16 bytes
define('APP_ENV',    'development'); // change to 'production' on live server
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
