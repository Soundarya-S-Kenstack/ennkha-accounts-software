<?php
class DistrictController {
    private const DISTRICTS = [
        ['602', 'Thiruvallur'],
        ['603', 'Chennai'],
        ['604', 'Kancheepuram'],
        ['605', 'Vellore'],
        ['606', 'Tiruvannamalai'],
        ['607', 'Viluppuram'],
        ['608', 'Salem'],
        ['609', 'Namakkal'],
        ['610', 'Erode'],
        ['611', 'The Nilgiris'],
        ['612', 'Dindigul'],
        ['613', 'Karur'],
        ['614', 'Tiruchirappalli'],
        ['615', 'Perambalur'],
        ['616', 'Ariyalur'],
        ['617', 'Cuddalore'],
        ['618', 'Nagapattinam'],
        ['619', 'Thiruvarur'],
        ['620', 'Thanjavur'],
        ['621', 'Pudukkottai'],
        ['622', 'Sivaganga'],
        ['623', 'Madurai'],
        ['624', 'Theni'],
        ['625', 'Virudhunagar'],
        ['626', 'Ramanathapuram'],
        ['627', 'Thoothukkudi'],
        ['628', 'Tirunelveli'],
        ['629', 'Kanniyakumari'],
        ['630', 'Dharmapuri'],
        ['631', 'Krishnagiri'],
        ['632', 'Coimbatore'],
        ['633', 'Tiruppur'],
    ];

    public static function ensureSeeded(): void {
        $db = Database::getInstance();
        $db->exec("CREATE TABLE IF NOT EXISTS district_codes (
            state_code VARCHAR(3) NOT NULL PRIMARY KEY,
            district VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $stmt = $db->prepare('INSERT INTO district_codes (state_code, district) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE district = VALUES(district)');
        foreach (self::DISTRICTS as [$code, $district]) {
            $stmt->execute([$code, $district]);
        }
    }

    public static function isValidCode(string $code): bool {
        self::ensureSeeded();
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT 1 FROM district_codes WHERE state_code = ? LIMIT 1');
        $stmt->execute([$code]);
        return (bool) $stmt->fetchColumn();
    }

    public static function index(): void {
        Middleware::requireAuth();
        self::ensureSeeded();

        $db = Database::getInstance();
        $stmt = $db->query('SELECT state_code, district FROM district_codes ORDER BY CAST(state_code AS UNSIGNED), district');
        Response::success($stmt->fetchAll());
    }
}
