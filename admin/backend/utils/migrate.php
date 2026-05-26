<?php
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Middleware.php';
require_once __DIR__ . '/../controllers/DistrictController.php';

try {
    $db = Database::getInstance();

    DistrictController::ensureSeeded();
    echo "District code table seeded successfully.\n";
    
    $columns = [
        'address' => "ALTER TABLE franchises ADD COLUMN address TEXT NULL",
        'gstin' => "ALTER TABLE franchises ADD COLUMN gstin VARCHAR(15) NULL AFTER co_logo",
        'signed_seal' => "ALTER TABLE franchises ADD COLUMN signed_seal VARCHAR(255) NULL AFTER co_logo",
        'brand_color' => "ALTER TABLE franchises ADD COLUMN brand_color VARCHAR(7) NULL",
        'tagline' => "ALTER TABLE franchises ADD COLUMN tagline VARCHAR(180) NULL",
        'authorized_signatory' => "ALTER TABLE franchises ADD COLUMN authorized_signatory VARCHAR(100) NULL",
        'signatory_designation' => "ALTER TABLE franchises ADD COLUMN signatory_designation VARCHAR(100) NULL",
        'bank_name' => "ALTER TABLE franchises ADD COLUMN bank_name VARCHAR(100) NULL",
        'upi_id' => "ALTER TABLE franchises ADD COLUMN upi_id VARCHAR(100) NULL",
        'account_holder_name' => "ALTER TABLE franchises ADD COLUMN account_holder_name VARCHAR(100) NULL",
        'co_logo_blob' => "ALTER TABLE franchises ADD COLUMN co_logo_blob MEDIUMBLOB NULL",
        'co_logo_mime' => "ALTER TABLE franchises ADD COLUMN co_logo_mime VARCHAR(100) NULL",
        'signed_seal_blob' => "ALTER TABLE franchises ADD COLUMN signed_seal_blob MEDIUMBLOB NULL",
        'signed_seal_mime' => "ALTER TABLE franchises ADD COLUMN signed_seal_mime VARCHAR(100) NULL",
    ];

    foreach ($columns as $column => $sql) {
        $stmt = $db->query("SHOW COLUMNS FROM franchises LIKE " . $db->quote($column));
        if ($stmt->fetch()) {
            echo "Column '$column' already exists.\n";
            continue;
        }

        $db->exec($sql);
        echo "Column '$column' added successfully.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
