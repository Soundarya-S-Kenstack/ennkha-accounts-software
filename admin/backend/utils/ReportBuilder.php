<?php
/**
 * Builds the datasets behind the Reports module.
 *
 * Every report returns ['title' => ..., 'columns' => [...], 'rows' => [...],
 * 'summary' => [...]] so the same definition feeds the on-screen table and the
 * CSV / Excel / PDF exports without duplicating any SQL.
 *
 * Franchise scoping is applied here, never in the caller, so an export can
 * never leak another franchise's data.
 */
class ReportBuilder {
    public const TYPES = [
        'invoice-summary'   => 'Invoice Summary',
        'quotation-summary' => 'Quotation Summary',
        'payment-summary'   => 'Payment / Receipt Summary',
        'outstanding'       => 'Outstanding Report',
        'client'            => 'Client Report',
        'gst'               => 'GST Report',
        'revenue'           => 'Revenue Report',
        'partial-payment'   => 'Partial Payment Report',
    ];

    public static function isType(string $type): bool {
        return array_key_exists($type, self::TYPES);
    }

    /**
     * @param array $filters from, to, franchise_id, financial_year, status, client_id
     */
    public static function build(string $type, array $filters): array {
        return match ($type) {
            'invoice-summary'   => self::invoiceSummary($filters),
            'quotation-summary' => self::quotationSummary($filters),
            'payment-summary'   => self::paymentSummary($filters),
            'outstanding'       => self::outstanding($filters),
            'client'            => self::clientReport($filters),
            'gst'               => self::gstReport($filters),
            'revenue'           => self::revenueReport($filters),
            'partial-payment'   => self::partialPaymentReport($filters),
            default             => Response::error('Unknown report type', 422),
        };
    }

    /** Normalizes filters and resolves the effective franchise scope. */
    public static function filters(array $user): array {
        $franchiseId = Middleware::scopedFranchiseId($user);

        return [
            'from'           => trim((string) Request::query('from', '')) ?: null,
            'to'             => trim((string) Request::query('to', '')) ?: null,
            'franchise_id'   => $franchiseId ?: null,
            'financial_year' => trim((string) Request::query('financial_year', '')) ?: null,
            'status'         => trim((string) Request::query('status', '')) ?: null,
            'client_id'      => (int) Request::query('client_id', 0) ?: null,
        ];
    }

    /** Meta lines shown on exports so a printed report is self-describing. */
    public static function metaFor(array $filters): array {
        $range = null;
        if ($filters['from'] || $filters['to']) {
            $range = ($filters['from'] ? date('d-m-Y', strtotime($filters['from'])) : 'Beginning')
                   . ' to ' . ($filters['to'] ? date('d-m-Y', strtotime($filters['to'])) : 'Today');
        }

        $franchiseName = null;
        if (!empty($filters['franchise_id'])) {
            $stmt = Database::getInstance()->prepare('SELECT co_name FROM franchises WHERE id = ?');
            $stmt->execute([$filters['franchise_id']]);
            $franchiseName = $stmt->fetchColumn() ?: null;
        }

        return array_filter([
            'Period'         => $range,
            'Franchise'      => $franchiseName ?: ($filters['franchise_id'] ? null : 'All franchises'),
            'Financial Year' => $filters['financial_year'],
            'Status'         => $filters['status'],
        ], fn($v) => $v !== null && $v !== '');
    }

    /** Shared WHERE fragments for a table aliased as $alias. */
    private static function scope(array $filters, string $alias, string $dateColumn = 'created_at'): array {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['franchise_id'])) {
            $where[]  = "$alias.franchise_id = ?";
            $params[] = $filters['franchise_id'];
        }
        if (!empty($filters['from'])) {
            $where[]  = "$alias.$dateColumn >= ?";
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $where[]  = "$alias.$dateColumn <= ?";
            $params[] = $filters['to'] . ' 23:59:59';
        }
        if (!empty($filters['client_id'])) {
            $where[]  = "$alias.client_id = ?";
            $params[] = $filters['client_id'];
        }

        return [$where, $params];
    }

    // ── 1. Invoice Summary ─────────────────────────────────────────────────
    private static function invoiceSummary(array $filters): array {
        [$where, $params] = self::scope($filters, 'i');
        if (!empty($filters['financial_year'])) { $where[] = 'i.financial_year = ?'; $params[] = $filters['financial_year']; }
        if (!empty($filters['status']))         { $where[] = 'i.payment_status = ?'; $params[] = $filters['status']; }

        $sql = 'SELECT i.invoice_no, i.financial_year, i.created_at AS invoice_date, i.due_date,
                       c.name AS client_name, c.client_ref_no, f.co_name AS franchise_name,
                       i.service_type, i.amount, i.tax_amount, i.discount_amount, i.total_amount,
                       i.amount_received, ROUND(i.total_amount - i.amount_received, 2) AS outstanding,
                       i.payment_status
                FROM invoices i
                JOIN clients c ON c.id = i.client_id
                JOIN franchises f ON f.id = i.franchise_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY i.created_at DESC';

        $rows = self::query($sql, $params);

        return [
            'title'   => 'Invoice Summary',
            'columns' => [
                ['key' => 'invoice_no',     'label' => 'Invoice No',   'type' => 'text'],
                ['key' => 'invoice_date',   'label' => 'Date',         'type' => 'date'],
                ['key' => 'client_name',    'label' => 'Client',       'type' => 'text'],
                ['key' => 'franchise_name', 'label' => 'Franchise',    'type' => 'text'],
                ['key' => 'service_type',   'label' => 'Service',      'type' => 'text'],
                ['key' => 'amount',         'label' => 'Taxable',      'type' => 'money'],
                ['key' => 'tax_amount',     'label' => 'GST',          'type' => 'money'],
                ['key' => 'total_amount',   'label' => 'Total',        'type' => 'money'],
                ['key' => 'amount_received','label' => 'Received',     'type' => 'money'],
                ['key' => 'outstanding',    'label' => 'Outstanding',  'type' => 'money'],
                ['key' => 'payment_status', 'label' => 'Status',       'type' => 'text'],
            ],
            'rows'    => $rows,
            'summary' => [
                'invoice_count'   => count($rows),
                'total_billed'    => self::sum($rows, 'total_amount'),
                'total_received'  => self::sum($rows, 'amount_received'),
                'total_outstanding' => self::sum($rows, 'outstanding'),
            ],
        ];
    }

    // ── 2. Quotation Summary ───────────────────────────────────────────────
    private static function quotationSummary(array $filters): array {
        [$where, $params] = self::scope($filters, 'q');
        if (!empty($filters['financial_year'])) { $where[] = 'q.financial_year = ?'; $params[] = $filters['financial_year']; }
        if (!empty($filters['status']))         { $where[] = 'q.status = ?';         $params[] = $filters['status']; }

        $sql = 'SELECT q.quotation_no, q.financial_year, q.created_at AS quotation_date, q.valid_until,
                       COALESCE(c.name, JSON_UNQUOTE(JSON_EXTRACT(q.draft_client, "$.name"))) AS client_name,
                       f.co_name AS franchise_name, q.service_type,
                       q.amount, q.tax_amount, q.total_amount, q.status
                FROM quotations q
                LEFT JOIN clients c ON c.id = q.client_id
                JOIN franchises f ON f.id = q.franchise_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY q.created_at DESC';

        $rows = self::query($sql, $params);

        $converted = count(array_filter($rows, fn($r) => $r['status'] === 'converted'));
        return [
            'title'   => 'Quotation Summary',
            'columns' => [
                ['key' => 'quotation_no',   'label' => 'Quotation No', 'type' => 'text'],
                ['key' => 'quotation_date', 'label' => 'Date',         'type' => 'date'],
                ['key' => 'client_name',    'label' => 'Client',       'type' => 'text'],
                ['key' => 'franchise_name', 'label' => 'Franchise',    'type' => 'text'],
                ['key' => 'service_type',   'label' => 'Service',      'type' => 'text'],
                ['key' => 'valid_until',    'label' => 'Valid Until',  'type' => 'date'],
                ['key' => 'amount',         'label' => 'Taxable',      'type' => 'money'],
                ['key' => 'tax_amount',     'label' => 'GST',          'type' => 'money'],
                ['key' => 'total_amount',   'label' => 'Total',        'type' => 'money'],
                ['key' => 'status',         'label' => 'Status',       'type' => 'text'],
            ],
            'rows'    => $rows,
            'summary' => [
                'quotation_count' => count($rows),
                'total_value'     => self::sum($rows, 'total_amount'),
                'converted_count' => $converted,
                'conversion_rate' => count($rows) ? round($converted / count($rows) * 100, 1) : 0,
            ],
        ];
    }

    // ── 3. Payment / Receipt Summary ───────────────────────────────────────
    private static function paymentSummary(array $filters): array {
        [$where, $params] = self::scope($filters, 'p', 'paid_on');
        // paid_on is a DATE column, so trim the time component the scope adds
        foreach ($params as $i => $value) {
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value)) {
                $params[$i] = substr($value, 0, 10);
            }
        }
        if (!empty($filters['financial_year'])) { $where[] = 'i.financial_year = ?'; $params[] = $filters['financial_year']; }

        $sql = 'SELECT p.paid_on, p.amount, p.payment_method, p.reference_no, p.note,
                       i.invoice_no, i.total_amount AS invoice_total,
                       c.name AS client_name, f.co_name AS franchise_name,
                       u.name AS recorded_by
                FROM invoice_payments p
                JOIN invoices i ON i.id = p.invoice_id
                JOIN clients c ON c.id = i.client_id
                JOIN franchises f ON f.id = p.franchise_id
                LEFT JOIN franchise_users u ON u.id = p.created_by
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY p.paid_on DESC, p.id DESC';

        $rows = self::query($sql, $params);

        return [
            'title'   => 'Payment / Receipt Summary',
            'columns' => [
                ['key' => 'paid_on',        'label' => 'Receipt Date', 'type' => 'date'],
                ['key' => 'invoice_no',     'label' => 'Invoice No',   'type' => 'text'],
                ['key' => 'client_name',    'label' => 'Client',       'type' => 'text'],
                ['key' => 'franchise_name', 'label' => 'Franchise',    'type' => 'text'],
                ['key' => 'invoice_total',  'label' => 'Invoice Total','type' => 'money'],
                ['key' => 'amount',         'label' => 'Received',     'type' => 'money'],
                ['key' => 'payment_method', 'label' => 'Mode',         'type' => 'text'],
                ['key' => 'reference_no',   'label' => 'Reference',    'type' => 'text'],
                ['key' => 'recorded_by',    'label' => 'Recorded By',  'type' => 'text'],
            ],
            'rows'    => $rows,
            'summary' => [
                'receipt_count'  => count($rows),
                'total_received' => self::sum($rows, 'amount'),
            ],
        ];
    }

    // ── 4. Outstanding Report ──────────────────────────────────────────────
    private static function outstanding(array $filters): array {
        [$where, $params] = self::scope($filters, 'i');
        $where[] = "i.payment_status <> 'paid'";
        $where[] = 'ROUND(i.total_amount - i.amount_received, 2) > 0';
        if (!empty($filters['financial_year'])) { $where[] = 'i.financial_year = ?'; $params[] = $filters['financial_year']; }

        $sql = 'SELECT i.invoice_no, i.created_at AS invoice_date, i.due_date,
                       c.name AS client_name, c.mobile, c.email,
                       f.co_name AS franchise_name,
                       i.total_amount, i.amount_received,
                       ROUND(i.total_amount - i.amount_received, 2) AS outstanding,
                       GREATEST(DATEDIFF(CURDATE(), i.due_date), 0) AS days_overdue,
                       i.payment_status
                FROM invoices i
                JOIN clients c ON c.id = i.client_id
                JOIN franchises f ON f.id = i.franchise_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY days_overdue DESC, outstanding DESC';

        $rows = self::query($sql, $params);

        $overdue = array_filter($rows, fn($r) => (int)$r['days_overdue'] > 0);
        return [
            'title'   => 'Outstanding Report',
            'columns' => [
                ['key' => 'invoice_no',      'label' => 'Invoice No',   'type' => 'text'],
                ['key' => 'invoice_date',    'label' => 'Date',         'type' => 'date'],
                ['key' => 'due_date',        'label' => 'Due Date',     'type' => 'date'],
                ['key' => 'client_name',     'label' => 'Client',       'type' => 'text'],
                ['key' => 'mobile',          'label' => 'Mobile',       'type' => 'text'],
                ['key' => 'franchise_name',  'label' => 'Franchise',    'type' => 'text'],
                ['key' => 'total_amount',    'label' => 'Invoice Total','type' => 'money'],
                ['key' => 'amount_received', 'label' => 'Received',     'type' => 'money'],
                ['key' => 'outstanding',     'label' => 'Outstanding',  'type' => 'money'],
                ['key' => 'days_overdue',    'label' => 'Days Overdue', 'type' => 'number'],
            ],
            'rows'    => $rows,
            'summary' => [
                'invoice_count'     => count($rows),
                'total_outstanding' => self::sum($rows, 'outstanding'),
                'overdue_count'     => count($overdue),
                'overdue_amount'    => self::sum($overdue, 'outstanding'),
            ],
        ];
    }

    // ── 5. Client Report ───────────────────────────────────────────────────
    private static function clientReport(array $filters): array {
        $where  = ['1=1'];
        $params = [];
        if (!empty($filters['franchise_id'])) { $where[] = 'c.franchise_id = ?'; $params[] = $filters['franchise_id']; }
        if (!empty($filters['from']))         { $where[] = 'c.created_at >= ?';  $params[] = $filters['from'] . ' 00:00:00'; }
        if (!empty($filters['to']))           { $where[] = 'c.created_at <= ?';  $params[] = $filters['to'] . ' 23:59:59'; }

        $sql = 'SELECT c.client_ref_no, c.name, c.type_of_org, c.date_of_incorporation,
                       c.pan, c.tan, c.gst AS primary_gstin,
                       (SELECT COUNT(*) FROM client_gstins g WHERE g.client_id = c.id) AS gstin_count,
                       c.mobile, c.email, c.district, c.state,
                       f.co_name AS franchise_name, c.created_at AS added_on,
                       COALESCE(inv.invoice_count, 0) AS invoice_count,
                       COALESCE(inv.total_billed, 0)  AS total_billed,
                       COALESCE(inv.total_received, 0) AS total_received,
                       ROUND(COALESCE(inv.total_billed, 0) - COALESCE(inv.total_received, 0), 2) AS outstanding
                FROM clients c
                JOIN franchises f ON f.id = c.franchise_id
                LEFT JOIN (
                    SELECT client_id, COUNT(*) AS invoice_count,
                           SUM(total_amount) AS total_billed,
                           SUM(amount_received) AS total_received
                    FROM invoices GROUP BY client_id
                ) inv ON inv.client_id = c.id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY c.name ASC';

        $rows = self::query($sql, $params);

        return [
            'title'   => 'Client Report',
            'columns' => [
                ['key' => 'client_ref_no',         'label' => 'Client Ref No', 'type' => 'text'],
                ['key' => 'name',                  'label' => 'Client Name',   'type' => 'text'],
                ['key' => 'type_of_org',           'label' => 'Org Type',      'type' => 'text'],
                ['key' => 'date_of_incorporation', 'label' => 'Date of Incorporation/Registration', 'type' => 'date'],
                ['key' => 'pan',                   'label' => 'PAN',           'type' => 'text'],
                ['key' => 'primary_gstin',         'label' => 'GSTIN',         'type' => 'text'],
                ['key' => 'gstin_count',           'label' => 'GST Count',     'type' => 'number'],
                ['key' => 'mobile',                'label' => 'Mobile',        'type' => 'text'],
                ['key' => 'franchise_name',        'label' => 'Franchise',     'type' => 'text'],
                ['key' => 'invoice_count',         'label' => 'Invoices',      'type' => 'number'],
                ['key' => 'total_billed',          'label' => 'Total Billed',  'type' => 'money'],
                ['key' => 'total_received',        'label' => 'Received',      'type' => 'money'],
                ['key' => 'outstanding',           'label' => 'Outstanding',   'type' => 'money'],
            ],
            'rows'    => $rows,
            'summary' => [
                'client_count'  => count($rows),
                'total_billed'  => self::sum($rows, 'total_billed'),
                'total_received'=> self::sum($rows, 'total_received'),
            ],
        ];
    }

    // ── 6. GST Report ──────────────────────────────────────────────────────
    private static function gstReport(array $filters): array {
        [$where, $params] = self::scope($filters, 'i');
        $where[] = 'i.tax_amount > 0';
        if (!empty($filters['financial_year'])) { $where[] = 'i.financial_year = ?'; $params[] = $filters['financial_year']; }

        // CGST/SGST split mirrors the invoice PDF: intra-state halves the tax.
        $sql = 'SELECT i.invoice_no, i.created_at AS invoice_date, i.financial_year,
                       c.name AS client_name, c.gst AS client_gstin, c.state AS client_state,
                       f.co_name AS franchise_name, f.gstin AS franchise_gstin,
                       i.amount AS taxable_value, i.tax_percent,
                       ROUND(i.tax_amount / 2, 2) AS cgst,
                       ROUND(i.tax_amount / 2, 2) AS sgst,
                       i.tax_amount AS total_tax, i.total_amount,
                       i.payment_status
                FROM invoices i
                JOIN clients c ON c.id = i.client_id
                JOIN franchises f ON f.id = i.franchise_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY i.created_at DESC';

        $rows = self::query($sql, $params);

        return [
            'title'   => 'GST Report',
            'columns' => [
                ['key' => 'invoice_no',    'label' => 'Invoice No',    'type' => 'text'],
                ['key' => 'invoice_date',  'label' => 'Date',          'type' => 'date'],
                ['key' => 'client_name',   'label' => 'Client',        'type' => 'text'],
                ['key' => 'client_gstin',  'label' => 'Client GSTIN',  'type' => 'text'],
                ['key' => 'franchise_gstin','label' => 'Supplier GSTIN','type' => 'text'],
                ['key' => 'taxable_value', 'label' => 'Taxable Value', 'type' => 'money'],
                ['key' => 'tax_percent',   'label' => 'Rate %',        'type' => 'number'],
                ['key' => 'cgst',          'label' => 'CGST',          'type' => 'money'],
                ['key' => 'sgst',          'label' => 'SGST',          'type' => 'money'],
                ['key' => 'total_tax',     'label' => 'Total GST',     'type' => 'money'],
                ['key' => 'total_amount',  'label' => 'Invoice Total', 'type' => 'money'],
            ],
            'rows'    => $rows,
            'summary' => [
                'invoice_count' => count($rows),
                'taxable_value' => self::sum($rows, 'taxable_value'),
                'total_cgst'    => self::sum($rows, 'cgst'),
                'total_sgst'    => self::sum($rows, 'sgst'),
                'total_tax'     => self::sum($rows, 'total_tax'),
            ],
        ];
    }

    // ── 7. Revenue Report ──────────────────────────────────────────────────
    private static function revenueReport(array $filters): array {
        [$where, $params] = self::scope($filters, 'i');
        if (!empty($filters['financial_year'])) { $where[] = 'i.financial_year = ?'; $params[] = $filters['financial_year']; }

        $sql = 'SELECT DATE_FORMAT(i.created_at, "%Y-%m") AS period,
                       DATE_FORMAT(i.created_at, "%b %Y")  AS period_label,
                       f.co_name AS franchise_name,
                       COUNT(*) AS invoice_count,
                       SUM(i.amount) AS taxable_value,
                       SUM(i.tax_amount) AS gst_collected,
                       SUM(i.total_amount) AS gross_billed,
                       SUM(i.amount_received) AS collected,
                       ROUND(SUM(i.total_amount) - SUM(i.amount_received), 2) AS outstanding
                FROM invoices i
                JOIN franchises f ON f.id = i.franchise_id
                WHERE ' . implode(' AND ', $where) . '
                GROUP BY period, period_label, f.id, f.co_name
                ORDER BY period DESC, gross_billed DESC';

        $rows = self::query($sql, $params);

        return [
            'title'   => 'Revenue Report',
            'columns' => [
                ['key' => 'period_label',   'label' => 'Month',       'type' => 'text'],
                ['key' => 'franchise_name', 'label' => 'Franchise',   'type' => 'text'],
                ['key' => 'invoice_count',  'label' => 'Invoices',    'type' => 'number'],
                ['key' => 'taxable_value',  'label' => 'Taxable',     'type' => 'money'],
                ['key' => 'gst_collected',  'label' => 'GST',         'type' => 'money'],
                ['key' => 'gross_billed',   'label' => 'Gross Billed','type' => 'money'],
                ['key' => 'collected',      'label' => 'Collected',   'type' => 'money'],
                ['key' => 'outstanding',    'label' => 'Outstanding', 'type' => 'money'],
            ],
            'rows'    => $rows,
            'summary' => [
                'gross_billed' => self::sum($rows, 'gross_billed'),
                'collected'    => self::sum($rows, 'collected'),
                'outstanding'  => self::sum($rows, 'outstanding'),
                'gst_collected'=> self::sum($rows, 'gst_collected'),
            ],
        ];
    }

    // ── 8. Partial Payment Report ──────────────────────────────────────────
    private static function partialPaymentReport(array $filters): array {
        [$where, $params] = self::scope($filters, 'i');
        $where[] = "i.payment_status = 'partial'";
        if (!empty($filters['financial_year'])) { $where[] = 'i.financial_year = ?'; $params[] = $filters['financial_year']; }

        $sql = 'SELECT i.invoice_no, i.created_at AS invoice_date, i.due_date,
                       c.name AS client_name, f.co_name AS franchise_name,
                       i.total_amount, i.amount_received,
                       ROUND(i.total_amount - i.amount_received, 2) AS outstanding,
                       ROUND(i.amount_received / NULLIF(i.total_amount, 0) * 100, 1) AS paid_percent,
                       (SELECT COUNT(*)  FROM invoice_payments p WHERE p.invoice_id = i.id) AS instalments,
                       (SELECT MAX(p.paid_on) FROM invoice_payments p WHERE p.invoice_id = i.id) AS last_payment_on
                FROM invoices i
                JOIN clients c ON c.id = i.client_id
                JOIN franchises f ON f.id = i.franchise_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY outstanding DESC';

        $rows = self::query($sql, $params);

        return [
            'title'   => 'Partial Payment Report',
            'columns' => [
                ['key' => 'invoice_no',      'label' => 'Invoice No',    'type' => 'text'],
                ['key' => 'invoice_date',    'label' => 'Date',          'type' => 'date'],
                ['key' => 'client_name',     'label' => 'Client',        'type' => 'text'],
                ['key' => 'franchise_name',  'label' => 'Franchise',     'type' => 'text'],
                ['key' => 'total_amount',    'label' => 'Invoice Total', 'type' => 'money'],
                ['key' => 'amount_received', 'label' => 'Received',      'type' => 'money'],
                ['key' => 'outstanding',     'label' => 'Outstanding',   'type' => 'money'],
                ['key' => 'paid_percent',    'label' => 'Paid %',        'type' => 'number'],
                ['key' => 'instalments',     'label' => 'Instalments',   'type' => 'number'],
                ['key' => 'last_payment_on', 'label' => 'Last Payment',  'type' => 'date'],
            ],
            'rows'    => $rows,
            'summary' => [
                'invoice_count'     => count($rows),
                'total_billed'      => self::sum($rows, 'total_amount'),
                'total_received'    => self::sum($rows, 'amount_received'),
                'total_outstanding' => self::sum($rows, 'outstanding'),
            ],
        ];
    }

    private static function query(string $sql, array $params): array {
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private static function sum(array $rows, string $key): float {
        $sum = 0.0;
        foreach ($rows as $row) $sum += (float)($row[$key] ?? 0);
        return round($sum, 2);
    }
}
