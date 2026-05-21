<?php
class BillingCalculator {
    public static function sanitizeItems(array $data, ?array $fallback = null): array {
        $raw = $data['service_items'] ?? null;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($raw) || count($raw) === 0) {
            $source = $fallback ?: $data;
            $raw = [[
                'service_name' => $source['service_type'] ?? '',
                'description' => $source['description'] ?? '',
                'quantity' => 1,
                'rate' => $source['amount'] ?? 0,
                'tax_percent' => $source['tax_percent'] ?? 0,
            ]];
        }

        $items = [];
        foreach ($raw as $item) {
            if (!is_array($item)) continue;

            $name = trim((string)($item['service_name'] ?? $item['name'] ?? ''));
            $desc = trim((string)($item['description'] ?? ''));
            $qty  = max(0, (float)($item['quantity'] ?? 1));
            $rate = max(0, (float)($item['rate'] ?? $item['price'] ?? $item['amount'] ?? 0));
            $tax  = max(0, (float)($item['tax_percent'] ?? $item['tax'] ?? 0));

            if ($name === '' && $desc === '' && $rate <= 0) continue;

            $amount = round($qty * $rate, 2);
            $taxAmount = round($amount * $tax / 100, 2);

            $items[] = [
                'service_name' => $name,
                'description' => $desc,
                'quantity' => $qty,
                'rate' => $rate,
                'tax_percent' => $tax,
                'amount' => $amount,
                'tax_amount' => $taxAmount,
                'total_amount' => round($amount + $taxAmount, 2),
            ];
        }

        return $items;
    }

    public static function totals(array $items, mixed $discountAmount = 0): array {
        $subtotal = 0.0;
        $taxTotal = 0.0;

        foreach ($items as $item) {
            $subtotal += (float)($item['amount'] ?? 0);
            $taxTotal += (float)($item['tax_amount'] ?? 0);
        }

        $discount = max(0, (float)$discountAmount);
        $grandTotal = max(0, $subtotal + $taxTotal - $discount);
        $taxPercent = $subtotal > 0 ? ($taxTotal / $subtotal) * 100 : 0;

        return [
            'amount' => round($subtotal, 2),
            'tax_percent' => round($taxPercent, 2),
            'tax_amount' => round($taxTotal, 2),
            'discount_amount' => round($discount, 2),
            'total_amount' => round($grandTotal, 2),
        ];
    }

    public static function serviceType(array $items): ?string {
        $names = array_values(array_filter(array_map(fn($item) => trim((string)($item['service_name'] ?? '')), $items)));
        if (count($names) === 0) return null;
        if (count($names) > 1) return 'Multiple services';
        return substr($names[0], 0, 100);
    }

    public static function description(array $items): ?string {
        $lines = [];
        foreach ($items as $item) {
            $desc = trim((string)($item['description'] ?? ''));
            if ($desc === '') continue;
            $name = trim((string)($item['service_name'] ?? 'Service'));
            $lines[] = $name . ': ' . $desc;
        }

        return count($lines) ? implode("\n", $lines) : null;
    }

    public static function encodeItems(array $items): string {
        return json_encode($items, JSON_UNESCAPED_SLASHES);
    }

    public static function decodeItems(array $doc): array {
        $raw = $doc['service_items'] ?? null;
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && count($decoded) > 0) return $decoded;
        }

        return self::sanitizeItems($doc);
    }
}
