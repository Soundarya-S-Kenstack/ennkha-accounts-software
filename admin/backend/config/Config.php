<?php
define('DB_HOST',    'localhost');
define('DB_NAME',    'u477027099_ennkha_fms');
define('DB_USER',    'u477027099_ennkha_mnk');
define('DB_PASS',    'phNxy74Cl:');
define('JWT_SECRET', 'ennkha_jwt_secret_change_this_to_64_random_chars_before_production');
define('JWT_EXPIRY', 28800); // 8 hours
define('UPLOAD_PATH',   dirname(__DIR__, 2) . '/uploads/');
// Derive the public URL prefix from the physical path difference between
// DOCUMENT_ROOT and the uploads directory — reliable across all server types
// (Apache, LiteSpeed, Nginx+PHP-FPM) regardless of URL rewrites or SCRIPT_NAME.
$_docRoot      = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$_uploadsPhys  = rtrim(str_replace('\\', '/', realpath(dirname(__DIR__, 2) . '/uploads') ?: dirname(__DIR__, 2) . '/uploads'), '/');
$_uploadsRel   = $_docRoot !== '' ? str_replace($_docRoot, '', $_uploadsPhys) : $_uploadsPhys;
define('UPLOAD_URL_PREFIX', rtrim($_uploadsRel, '/') . '/');
unset($_docRoot, $_uploadsPhys, $_uploadsRel);
define('AES_KEY',    'ennkha_aes_key_32bytes_change!!'); // must be exactly 32 bytes
define('AES_IV',     'ennkha_iv_16byte');                // must be exactly 16 bytes
define('APP_ENV',    'development'); // change to 'production' on live server
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
