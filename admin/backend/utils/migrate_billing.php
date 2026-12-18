<?php
/**
 * Applies the Accounts & Billing upgrade migration.
 * Run from the CLI:  php backend/utils/migrate_billing.php
 * Safe to re-run — every statement in the .sql file is guarded.
 */
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';

$file = __DIR__ . '/../migrations/add_accounts_billing_upgrade.sql';
if (!file_exists($file)) {
    fwrite(STDERR, "Migration file not found: $file\n");
    exit(1);
}

$sql = file_get_contents($file);

// Strip comment-only lines so they don't confuse the naive splitter
$lines = [];
foreach (explode("\n", $sql) as $line) {
    if (preg_match('/^\s*--/', $line)) continue;
    $lines[] = $line;
}
$sql = implode("\n", $lines);

$statements = array_values(array_filter(array_map('trim', explode(';', $sql)), fn($s) => $s !== ''));

$db = Database::getInstance();
$applied = 0;

foreach ($statements as $i => $statement) {
    try {
        $db->exec($statement);
        $applied++;
    } catch (PDOException $e) {
        fwrite(STDERR, sprintf("Statement %d failed: %s\n%s\n", $i + 1, $e->getMessage(), substr($statement, 0, 200)));
        exit(1);
    }
}

echo "Migration applied successfully ($applied statements).\n";
