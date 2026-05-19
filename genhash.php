<?php
require_once __DIR__ . '/backend/config/Config.php';
require_once __DIR__ . '/backend/config/Database.php';

$password = 'Admin@123';
$hash     = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

try {
    $db   = Database::getInstance();
    $stmt = $db->prepare("UPDATE franchise_users SET password_hash = ? WHERE email = 'mmts2026@ennkha.com'");
    $stmt->execute([$hash]);
    $rows = $stmt->rowCount();
    echo "<h2 style='font-family:sans-serif;color:green'>✅ Password updated successfully!</h2>";
    echo "<p style='font-family:sans-serif'><b>Email:</b> mmts2026@ennkha.com</p>";
    echo "<p style='font-family:sans-serif'><b>Password:</b> $password</p>";
    echo "<p style='font-family:sans-serif;color:red'><b>Delete this file after logging in!</b></p>";
} catch (Exception $e) {
    echo "<h2 style='font-family:sans-serif;color:red'>❌ Error: " . $e->getMessage() . "</h2>";
}
