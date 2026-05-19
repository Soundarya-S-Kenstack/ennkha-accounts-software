<?php
require_once __DIR__ . '/backend/config/Config.php';
require_once __DIR__ . '/backend/config/Database.php';

// ── Config ────────────────────────────────────────────────────────────────────
$entries = [
    ['franchise_id' => 2, 'name' => 'RK Audit Firm Admin',           'email' => 'rajkaudit65@ennkha.com',    'password' => 'Franchise@123', 'role' => 'franchise_admin'],
    ['franchise_id' => 3, 'name' => 'RD Audit & Co Admin',           'email' => 'rdaud2397@ennkha.com',      'password' => 'Franchise@123', 'role' => 'franchise_admin'],
    ['franchise_id' => 4, 'name' => 'NS Consultancy Admin',          'email' => 'nsshalini98@ennkha.com',   'password' => 'Franchise@123', 'role' => 'franchise_admin'],
    ['franchise_id' => 5, 'name' => 'Thiruppathi & Co Admin',        'email' => 'tcconsulting@ennkha.com',  'password' => 'Franchise@123', 'role' => 'franchise_admin'],
    ['franchise_id' => 6, 'name' => 'Radhaswamy & Associates Admin', 'email' => 'rsassociates26@ennkha.com','password' => 'Franchise@123', 'role' => 'franchise_admin'],
];
// ── Run ───────────────────────────────────────────────────────────────────────
try {
    $db = Database::getInstance();

    echo "<style>body{font-family:sans-serif;max-width:700px;margin:40px auto;} table{width:100%;border-collapse:collapse;} td,th{padding:8px 12px;border:1px solid #ddd;text-align:left;} tr:nth-child(even){background:#f9f9f9;} .ok{color:green;} .skip{color:orange;} .err{color:red;}</style>";
    echo "<h2>EnnKha — Franchise User Setup</h2><table>";
    echo "<tr><th>Franchise ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr>";

    foreach ($entries as $e) {
        $check = $db->prepare('SELECT id FROM franchise_users WHERE email = ?');
        $check->execute([$e['email']]);
        if ($check->fetch()) {
            echo "<tr><td>{$e['franchise_id']}</td><td>{$e['name']}</td><td>{$e['email']}</td><td>{$e['role']}</td><td class='skip'>⚠ Already exists — skipped</td></tr>";
            continue;
        }

        $hash = password_hash($e['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $db->prepare('INSERT INTO franchise_users (franchise_id, name, email, password_hash, role) VALUES (?,?,?,?,?)');
        $stmt->execute([$e['franchise_id'], $e['name'], $e['email'], $hash, $e['role']]);
        echo "<tr><td>{$e['franchise_id']}</td><td>{$e['name']}</td><td>{$e['email']}</td><td>{$e['role']}</td><td class='ok'>✅ Created</td></tr>";
    }

    echo "</table>";
    echo "<br><div style='background:#f0fdf4;border:1px solid #bbf7d0;padding:16px;border-radius:8px;'>";
    echo "<b>Default password for all franchise accounts:</b> <code>Franchise@123</code><br>";
    echo "<b style='color:red'>Delete this file after setup!</b>";
    echo "</div>";

} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
