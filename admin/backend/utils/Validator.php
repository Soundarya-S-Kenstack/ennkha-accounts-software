<?php
/**
 * Server-side validation for Indian statutory identifiers and billing fields.
 * Mirrors frontend/src/utils/validators.js — keep the two in sync.
 */
class Validator {
    /** PAN: AAAAA9999A */
    public const PAN_REGEX = '/^[A-Z]{5}[0-9]{4}[A-Z]$/';

    /** TAN: AAAA99999A */
    public const TAN_REGEX = '/^[A-Z]{4}[0-9]{5}[A-Z]$/';

    /**
     * GSTIN: 15 chars — 2-digit state code + 10-char PAN + entity code
     * + 'Z' + checksum char.
     */
    public const GSTIN_REGEX = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][0-9A-Z]Z[0-9A-Z]$/';

    /** Valid GST state / UT codes (01–38, plus 97 Other Territory and 99 Centre). */
    public const STATE_CODES = [
        '01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16',
        '17','18','19','20','21','22','23','24','25','26','27','28','29','30','31','32',
        '33','34','35','36','37','38','97','99',
    ];

    public static function normalize(?string $value): string {
        return strtoupper(trim((string) $value));
    }

    public static function isPan(?string $value): bool {
        return (bool) preg_match(self::PAN_REGEX, self::normalize($value));
    }

    public static function isTan(?string $value): bool {
        return (bool) preg_match(self::TAN_REGEX, self::normalize($value));
    }

    /**
     * Full GSTIN check: structural pattern, valid state code, embedded PAN,
     * and the official mod-36 checksum digit.
     */
    public static function isGstin(?string $value): bool {
        $gst = self::normalize($value);
        if (!preg_match(self::GSTIN_REGEX, $gst))            return false;
        if (!in_array(substr($gst, 0, 2), self::STATE_CODES, true)) return false;
        if (!self::isPan(substr($gst, 2, 10)))               return false;
        return self::gstinChecksum(substr($gst, 0, 14)) === substr($gst, 14, 1);
    }

    /**
     * GSTIN check character: base-36 weighted sum over the first 14 chars,
     * alternating factors of 1 and 2, folding each product's quotient+remainder.
     */
    public static function gstinChecksum(string $first14): string {
        $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $sum = 0;
        for ($i = 0; $i < 14; $i++) {
            $code   = strpos($alphabet, $first14[$i]);
            if ($code === false) return '';
            $factor  = ($i % 2 === 0) ? 1 : 2;
            $product = $code * $factor;
            $sum    += intdiv($product, 36) + ($product % 36);
        }
        return $alphabet[(36 - ($sum % 36)) % 36];
    }

    /** Aadhaar: 12 digits (spaces tolerated on input). */
    public static function isAadhaar(?string $value): bool {
        return (bool) preg_match('/^[0-9]{12}$/', preg_replace('/\s+/', '', (string) $value));
    }

    /** Financial year label: 2025-26 (second half must follow the first). */
    public static function isFinancialYear(?string $value): bool {
        $fy = trim((string) $value);
        if (!preg_match('/^(\d{4})-(\d{2})$/', $fy, $m)) return false;
        return ((int) $m[1] + 1) % 100 === (int) $m[2];
    }

    /** Current financial year, e.g. 2025-26. April is the FY start in India. */
    public static function currentFinancialYear(?int $timestamp = null): string {
        $ts    = $timestamp ?? time();
        $year  = (int) date('Y', $ts);
        $start = (int) date('n', $ts) >= 4 ? $year : $year - 1;
        return $start . '-' . str_pad((string) (($start + 1) % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function isDate(?string $value): bool {
        $v = trim((string) $value);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) return false;
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /**
     * Validates a client payload. Returns a field => message map;
     * empty means valid. Blank optional identifiers are skipped.
     */
    public static function clientFields(array $data): array {
        $errors = [];

        if (array_key_exists('name', $data) && trim((string) $data['name']) === '') {
            $errors['name'] = 'Client name is required';
        }
        if (!empty($data['pan']) && !self::isPan($data['pan'])) {
            $errors['pan'] = 'PAN must match AAAAA9999A (e.g. ABCDE1234F)';
        }
        if (!empty($data['tan']) && !self::isTan($data['tan'])) {
            $errors['tan'] = 'TAN must match AAAA99999A (e.g. ABCD12345E)';
        }
        if (!empty($data['gst']) && !self::isGstin($data['gst'])) {
            $errors['gst'] = 'Invalid GSTIN — must be a valid 15-character GST number';
        }
        if (!empty($data['aadhaar']) && !self::isAadhaar($data['aadhaar'])) {
            $errors['aadhaar'] = 'Aadhaar must be 12 digits';
        }
        if (!empty($data['date_of_incorporation']) && !self::isDate($data['date_of_incorporation'])) {
            $errors['date_of_incorporation'] = 'Date of Incorporation/Registration must be a valid date';
        }
        if (!empty($data['date_of_incorporation']) && self::isDate($data['date_of_incorporation'])
            && strtotime($data['date_of_incorporation']) > time()) {
            $errors['date_of_incorporation'] = 'Date of Incorporation/Registration cannot be in the future';
        }
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email address';
        }
        if (!empty($data['pin_code']) && !preg_match('/^[1-9][0-9]{5}$/', trim((string) $data['pin_code']))) {
            $errors['pin_code'] = 'PIN code must be 6 digits';
        }
        if (!empty($data['mobile'])) {
            $digits = preg_replace('/\D+/', '', (string) $data['mobile']);
            if (strlen($digits) < 10 || strlen($digits) > 12) {
                $errors['mobile'] = 'Mobile number must be 10 digits';
            }
        }

        return $errors;
    }

    /**
     * Validates a list of GSTIN entries for one client.
     * Returns [normalizedRows, errors].
     */
    public static function gstinList(mixed $raw): array {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) return [[], []];

        $rows   = [];
        $errors = [];
        $seen   = [];

        foreach ($raw as $idx => $entry) {
            $gstin = self::normalize(is_array($entry) ? ($entry['gstin'] ?? '') : (string) $entry);
            if ($gstin === '') continue;

            if (!self::isGstin($gstin)) {
                $errors["gstins.$idx"] = "'$gstin' is not a valid GSTIN";
                continue;
            }
            if (isset($seen[$gstin])) {
                $errors["gstins.$idx"] = "Duplicate GSTIN '$gstin'";
                continue;
            }
            $seen[$gstin] = true;

            $rows[] = [
                'gstin'      => $gstin,
                'state_code' => substr($gstin, 0, 2),
                'trade_name' => is_array($entry) ? (trim((string) ($entry['trade_name'] ?? '')) ?: null) : null,
                'is_primary' => is_array($entry) ? (int) (bool) ($entry['is_primary'] ?? 0) : 0,
            ];
        }

        // Exactly one primary; default to the first entry.
        if ($rows) {
            $primaryIdx = null;
            foreach ($rows as $i => $row) {
                if ($row['is_primary']) { $primaryIdx = $i; break; }
            }
            foreach ($rows as $i => &$row) $row['is_primary'] = ($i === ($primaryIdx ?? 0)) ? 1 : 0;
            unset($row);
        }

        return [$rows, $errors];
    }

    /** Sends a 422 with a field => message map when validation failed. */
    public static function failIfErrors(array $errors): void {
        if (!empty($errors)) {
            Response::error('Validation failed', 422, $errors);
        }
    }
}
