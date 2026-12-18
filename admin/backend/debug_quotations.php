<?php
require_once __DIR__ . '/config/Config.php';
require_once __DIR__ . '/config/Database.php';

$db = Database::getInstance();

// Simulate the exact query from QuotationController::index with created_by=1
$where  = ['1=1'];
$params = [];
$createdBy = 1;

if ($createdBy) {
    $where[]  = 'q.created_by = ?';
    $params[] = $createdBy;
}

$ws = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM quotations q JOIN clients c ON c.id = q.client_id WHERE $ws");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
echo "Total with created_by=1 filter: $total\n";

$stmt = $db->prepare("SELECT q.*, c.name AS client_name, c.client_ref_no, f.co_name AS franchise_name
    FROM quotations q
    JOIN clients c ON c.id = q.client_id
    JOIN franchises f ON f.id = q.franchise_id
    WHERE $ws ORDER BY q.created_at DESC LIMIT 20 OFFSET 0");
$stmt->execute($params);
$rows = $stmt->fetchAll();
echo "\nRows returned:\n";
foreach ($rows as $r) {
    echo "  ID:{$r['id']}  No:{$r['quotation_no']}  Status:{$r['status']}  created_by:{$r['created_by']}\n";
}

// Also check without filter (what franchise view returns)
echo "\n--- Without filter (all quotations) ---\n";
$stmt2 = $db->query("SELECT q.id, q.quotation_no, q.status, q.created_by FROM quotations q ORDER BY q.id DESC");
foreach ($stmt2->fetchAll() as $r) {
    echo "  ID:{$r['id']}  No:{$r['quotation_no']}  Status:{$r['status']}  created_by:{$r['created_by']}\n";
}
