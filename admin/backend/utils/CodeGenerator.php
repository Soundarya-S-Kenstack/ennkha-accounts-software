<?php
class CodeGenerator {
    /**
     * Franchise code: 001614RKA0326
     */
    public static function franchiseCode(
        string $franchiseNo,
        string $districtCode,
        string $alphaCode,
        string $yearMonth
    ): string {
        return sprintf('%03s', $franchiseNo)
             . sprintf('%03s', $districtCode)
             . strtoupper($alphaCode)
             . $yearMonth;
    }

    /**
     * Client reference: S001RKA001
     * enrolNo = next sequential number within this franchise
     */
    public static function clientRefNo(
        string $clientName,
        int $enrolNo,
        string $alphaCode,
        string $franchiseNo
    ): string {
        $first = strtoupper(preg_replace('/[^A-Za-z]/', '', $clientName)[0] ?? 'X');
        return $first
             . sprintf('%03d', $enrolNo)
             . strtoupper($alphaCode)
             . sprintf('%03s', $franchiseNo);
    }

    /**
     * Quotation number: QT-RKA-2026-0042
     */
    public static function quotationNo(string $alphaCode, int $sequential): string {
        return 'QT-' . strtoupper($alphaCode) . '-' . date('Y') . '-' . sprintf('%04d', $sequential);
    }

    /**
     * Invoice number: INV-RKA-2026-0087
     */
    public static function invoiceNo(string $alphaCode, int $sequential): string {
        return 'INV-' . strtoupper($alphaCode) . '-' . date('Y') . '-' . sprintf('%04d', $sequential);
    }

    /**
     * Next enrol number for a franchise (count existing clients + 1)
     */
    public static function nextEnrolNo(int $franchiseId): int {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT COUNT(*) FROM clients WHERE franchise_id = ?');
        $stmt->execute([$franchiseId]);
        return (int) $stmt->fetchColumn() + 1;
    }

    /**
     * Next sequential for quotations in a franchise for current year
     */
    public static function nextQuotationSeq(int $franchiseId): int {
        $db   = Database::getInstance();
        $year = date('Y');
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM quotations
             WHERE franchise_id = ? AND YEAR(created_at) = ?"
        );
        $stmt->execute([$franchiseId, $year]);
        return (int) $stmt->fetchColumn() + 1;
    }

    /**
     * Next sequential for invoices in a franchise for current year
     */
    public static function nextInvoiceSeq(int $franchiseId): int {
        $db   = Database::getInstance();
        $year = date('Y');
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM invoices
             WHERE franchise_id = ? AND YEAR(created_at) = ?"
        );
        $stmt->execute([$franchiseId, $year]);
        return (int) $stmt->fetchColumn() + 1;
    }

    /**
     * Encrypt IT password using AES-256-CBC
     */
    public static function encryptItPassword(string $plain): string {
        $encrypted = openssl_encrypt($plain, 'AES-256-CBC', AES_KEY, 0, AES_IV);
        return base64_encode($encrypted);
    }

    /**
     * Decrypt IT password
     */
    public static function decryptItPassword(string $encrypted): string {
        $decoded = base64_decode($encrypted);
        return openssl_decrypt($decoded, 'AES-256-CBC', AES_KEY, 0, AES_IV) ?: '';
    }
}
