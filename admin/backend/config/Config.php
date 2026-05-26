<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'u477027099_ennkha_fms');
define('DB_USER', 'u477027099_ennkha_mnk');
define('DB_PASS', 'phNxy74Cl:');
define('JWT_SECRET', 'ennkha_jwt_secret_change_this_to_64_random_chars_before_production');
define('JWT_EXPIRY', 28800); // 8 hours

// Optional runtime overrides for persistent hosting storage:
// - ENNKHA_UPLOAD_PATH: absolute physical path for uploaded files
// - ENNKHA_UPLOAD_URL_PREFIX: public URL prefix mapped to that folder
$_defaultUploadPath = dirname(__DIR__, 2) . '/uploads/';
$_configuredUploadPath = trim((string) (getenv('ENNKHA_UPLOAD_PATH') ?: ($_SERVER['ENNKHA_UPLOAD_PATH'] ?? '')));
$_uploadPath = $_configuredUploadPath !== '' ? $_configuredUploadPath : $_defaultUploadPath;
$_uploadPath = rtrim(str_replace('\\', '/', $_uploadPath), '/') . '/';
define('UPLOAD_PATH', $_uploadPath);

// Ensure common upload directories exist even on fresh deploys.
foreach (['', 'logos', 'seals', 'avatars'] as $_subDir) {
    $_dir = UPLOAD_PATH . ($_subDir !== '' ? $_subDir . '/' : '');
    if (!is_dir($_dir)) {
        @mkdir($_dir, 0755, true);
    }
}

$_configuredUploadUrlPrefix = trim((string) (getenv('ENNKHA_UPLOAD_URL_PREFIX') ?: ($_SERVER['ENNKHA_UPLOAD_URL_PREFIX'] ?? '')));
if ($_configuredUploadUrlPrefix !== '') {
    define('UPLOAD_URL_PREFIX', rtrim($_configuredUploadUrlPrefix, '/') . '/');
} else {
    // Derive the public URL prefix from DOCUMENT_ROOT when no explicit override exists.
    $_docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
    $_uploadsPhys = rtrim(str_replace('\\', '/', realpath(UPLOAD_PATH) ?: UPLOAD_PATH), '/');
    $_uploadsRel = $_docRoot !== '' ? str_replace($_docRoot, '', $_uploadsPhys) : $_uploadsPhys;
    define('UPLOAD_URL_PREFIX', rtrim($_uploadsRel, '/') . '/');
    unset($_docRoot, $_uploadsPhys, $_uploadsRel);
}
unset($_defaultUploadPath, $_configuredUploadPath, $_uploadPath, $_configuredUploadUrlPrefix, $_subDir, $_dir);

define('AES_KEY', 'ennkha_aes_key_32bytes_change!!'); // must be exactly 32 bytes
define('AES_IV', 'ennkha_iv_16byte');                // must be exactly 16 bytes
define('APP_ENV', 'development'); // change to 'production' on live server
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
