<?php
class InvoiceController {
    public static function index(): void {
        $user     = Middleware::requireAuth();
        $db       = Database::getInstance();
        $franchId = Middleware::scopedFranchiseId($user);
        $status   = Request::query('payment_status', '');
        $clientId = (int) Request::query('client_id', 0);
        $createdBy = (int) Request::query('created_by', 0);
        $search   = trim(Request::query('search', ''));
        $page     = max(1, (int) Request::query('page', 1));
        $limit    = min(100, max(10, (int) Request::query('limit', 20)));
        $offset   = ($page - 1) * $limit;

        $where  = ['1=1'];
        $params = [];
        if ($franchId) {
            $where[]  = 'i.franchise_id = ?';
            $params[] = $franchId;
        }
        if ($createdBy) {
            $where[]  = 'i.created_by = ?';
            $params[] = $createdBy;
        }
        if ($status === 'cancelled') {
    $where[] = "i.invoice_status = 'cancelled'";
} elseif ($status) {
    $where[]  = 'i.payment_status = ?';
    $params[] = $status;
}
        if ($clientId) {
            $where[]  = 'i.client_id = ?';
            $params[] = $clientId;
        }
        if ($search) {
            $where[]  = '(i.invoice_no LIKE ? OR c.name LIKE ? OR i.service_type LIKE ? OR CAST(i.service_items AS CHAR) LIKE ?)';
            $s = "%$search%";
            $params   = [...$params, $s, $s, $s, $s];
        }
        if ($fy = trim((string) Request::query('financial_year', ''))) {
            $where[]  = 'i.financial_year = ?';
            $params[] = $fy;
        }
        $ws = implode(' AND ', $where);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM invoices i JOIN clients c ON c.id = i.client_id WHERE $ws");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $db->prepare("SELECT i.*, c.name AS client_name, c.client_ref_no, f.co_name AS franchise_name,
            ROUND(i.total_amount - i.amount_received, 2) AS outstanding_amount,
            CASE WHEN i.due_date < CURDATE() AND i.payment_status != 'paid' THEN 1 ELSE 0 END AS is_overdue
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            JOIN franchises f ON f.id = i.franchise_id
            WHERE $ws ORDER BY i.created_at DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);

        Response::paginated($stmt->fetchAll(), $total, $page, $limit);
    }

    public static function store(): void {
        $user = Middleware::requireAuth();
        $data = Request::body();
        $db   = Database::getInstance();

        if (empty($data['client_id'])) Response::error('client_id required', 422);
        $cStmt = $db->prepare('SELECT franchise_id FROM clients WHERE id = ?');
        $cStmt->execute([(int)$data['client_id']]);
        $clientRow = $cStmt->fetch();
        if (!$clientRow) Response::error('Client not found', 404);
        $franchId = (int)$clientRow['franchise_id'];
        if (!$franchId) Response::error('franchise_id required', 422);
        $items = BillingCalculator::sanitizeItems($data);
        if (empty($items)) Response::error('At least one service item is required', 422);
        $totals = BillingCalculator::totals($items, $data['discount_amount'] ?? 0);

        $stmt = $db->prepare('SELECT alpha_code FROM franchises WHERE id = ?');
        $stmt->execute([$franchId]);
        $fr = $stmt->fetch();
        if (!$fr) Response::error('Franchise not found', 404);

        $seq   = CodeGenerator::nextInvoiceSeq($franchId);
        $invNo = CodeGenerator::invoiceNo($fr['alpha_code'], $seq);

        $financialYear = trim((string)($data['financial_year'] ?? '')) ?: Validator::currentFinancialYear();
        if (!Validator::isFinancialYear($financialYear)) {
            Response::error('Validation failed', 422, ['financial_year' => 'Financial year must look like 2025-26']);
        }

        $stmt = $db->prepare('INSERT INTO invoices
            (franchise_id, client_id, quotation_id, invoice_no, financial_year, service_type, description, terms_conditions,
             service_items, amount, tax_percent, tax_amount, discount_amount, total_amount, payment_status, payment_method, due_date, created_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $franchId,
            (int)$data['client_id'],
            !empty($data['quotation_id']) ? (int)$data['quotation_id'] : null,
            $invNo,
            $financialYear,
            BillingCalculator::serviceType($items),
            BillingCalculator::description($items),
            $data['terms_conditions'] ?? null,
            BillingCalculator::encodeItems($items),
            $totals['amount'],
            $totals['tax_percent'],
            $totals['tax_amount'],
            $totals['discount_amount'],
            $totals['total_amount'],
            'unpaid',
            $data['payment_method'] ?? null,
            $data['due_date'] ?? date('Y-m-d', strtotime('+30 days')),
            $user['user_id'],
        ]);

        $id  = (int)$db->lastInsertId();
        Response::success(self::findById($id), 'Invoice created', 201);
    }

    public static function show(string $id): void {
        $user = Middleware::requireAuth();
        $inv  = self::findById((int)$id);
        if (!$inv) Response::error('Invoice not found', 404);
        Middleware::assertOwnership($user, (int)$inv['franchise_id']);
        $inv['payments'] = self::fetchPayments(Database::getInstance(), (int)$id);
        Response::success($inv);
    }

    public static function update(string $id): void {
        $user = Middleware::requireAuth();
        $inv  = self::findById((int)$id);
        if (!$inv) Response::error('Invoice not found', 404);
        Middleware::assertOwnership($user, (int)$inv['franchise_id']);
        self::assertCanMutate($user, $inv);

        // A created invoice is a finalized financial document: its figures are
        // immutable. Only non-financial follow-up fields stay editable, and any
        // invoice with money against it is locked entirely.
        if ($inv['payment_status'] === 'paid') Response::error('Cannot edit a paid invoice', 422);
if ($inv['payment_status'] === 'paid') {
    Response::error('Cannot edit a paid invoice', 422);
}

if ((float)($inv['amount_received'] ?? 0) > 0) {
    Response::error('Cannot edit an invoice that has recorded payments', 422);
}

if (($inv['invoice_status'] ?? 'active') === 'cancelled') {
    Response::error('Cannot edit a cancelled invoice', 422);
}

        $data   = Request::body();
        $db     = Database::getInstance();
        $sets   = [];
        $params = [];

        if (array_key_exists('service_items', $data) || array_key_exists('amount', $data)
            || array_key_exists('tax_percent', $data) || array_key_exists('discount_amount', $data)) {
            Response::error('Invoice amounts cannot be changed after the invoice is created', 422);
        }

        $editable = ['terms_conditions','due_date','payment_method'];
        foreach ($editable as $f) {
            if (array_key_exists($f, $data)) {
                $sets[]   = "$f = ?";
                $params[] = $data[$f];
            }
        }
        if (empty($sets)) Response::error('No fields to update', 422);
        $params[] = (int)$id;
        $db->prepare('UPDATE invoices SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
        Response::success(self::findById((int)$id), 'Invoice updated');
    }


    /**
     * Records a receipt against an invoice. A partial payment carries the
     * amount received; totals and status are derived from the payment history
     * so Total Received and Outstanding always reconcile.
     */
    public static function recordPayment(string $id): void {
        $user = Middleware::requireAuth();
        $inv  = self::findById((int)$id);
        if (!$inv) Response::error('Invoice not found', 404);
        Middleware::assertOwnership($user, (int)$inv['franchise_id']);
        self::assertCanMutate($user, $inv);

        if (($inv['invoice_status'] ?? 'active') === 'cancelled') {
            Response::error('Cannot record payment for a cancelled invoice', 422);
        }

        if ($inv['payment_status'] === 'paid') {
            Response::error('Invoice already fully paid', 409);
        }

        $data       = Request::body();
        $method     = $data['payment_method'] ?? $inv['payment_method'];
        $full       = (bool)($data['full_payment'] ?? true);
        $total      = round((float)$inv['total_amount'], 2);
        $received   = round((float)($inv['amount_received'] ?? 0), 2);
        $dueNow     = round($total - $received, 2);

        if ($dueNow <= 0) Response::error('Nothing is outstanding on this invoice', 409);

        $amount = $full ? $dueNow : round((float)($data['amount'] ?? 0), 2);

        if (!$full) {
            if ($amount <= 0) {
                Response::error('Validation failed', 422, ['amount' => 'Amount received must be greater than zero']);
            }
            if ($amount > $dueNow) {
                Response::error('Validation failed', 422, [
                    'amount' => 'Amount received cannot exceed the outstanding amount of ' . number_format($dueNow, 2),
                ]);
            }
        }

        $paidOn = trim((string)($data['paid_on'] ?? '')) ?: date('Y-m-d');
        if (!Validator::isDate($paidOn)) {
            Response::error('Validation failed', 422, ['paid_on' => 'Payment date must be a valid date']);
        }
        if (strtotime($paidOn) > strtotime(date('Y-m-d'))) {
            Response::error('Validation failed', 422, ['paid_on' => 'Payment date cannot be in the future']);
        }

        $newReceived = round($received + $amount, 2);
        $isSettled   = $newReceived >= $total - 0.009;
        $status      = $isSettled ? 'paid' : 'partial';

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $db->prepare('INSERT INTO invoice_payments
                (invoice_id, franchise_id, amount, payment_method, reference_no, paid_on, note, created_by)
                VALUES (?,?,?,?,?,?,?,?)')
               ->execute([
                   (int)$id,
                   (int)$inv['franchise_id'],
                   $amount,
                   $method,
                   trim((string)($data['reference_no'] ?? '')) ?: null,
                   $paidOn,
                   trim((string)($data['note'] ?? '')) ?: null,
                   $user['user_id'],
               ]);

            $db->prepare('UPDATE invoices SET amount_received = ?, payment_status = ?, payment_method = ?,
                          paid_at = ? WHERE id = ?')
               ->execute([
                   $newReceived,
                   $status,
                   $method,
                   $isSettled ? date('Y-m-d H:i:s', strtotime($paidOn)) : null,
                   (int)$id,
               ]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        $invoice = self::findById((int)$id);
        $invoice['payments'] = self::fetchPayments($db, (int)$id);

        Response::success($invoice, $isSettled ? 'Invoice fully paid' : 'Partial payment recorded');
    }

    /** Payment/receipt history for one invoice. */
    public static function payments(string $id): void {
        $user = Middleware::requireAuth();
        $inv  = self::findById((int)$id);
        if (!$inv) Response::error('Invoice not found', 404);
        Middleware::assertOwnership($user, (int)$inv['franchise_id']);

        $db = Database::getInstance();
        Response::success([
            'invoice_no'      => $inv['invoice_no'],
            'total_amount'    => round((float)$inv['total_amount'], 2),
            'amount_received' => round((float)($inv['amount_received'] ?? 0), 2),
            'outstanding'     => round((float)$inv['total_amount'] - (float)($inv['amount_received'] ?? 0), 2),
            'payment_status'  => $inv['payment_status'],
            'payments'        => self::fetchPayments($db, (int)$id),
        ]);
    }

    /** Reverses a recorded payment and recalculates the invoice status. */
    public static function deletePayment(string $id, string $paymentId): void {
        $user = Middleware::requireAuth();
        $inv  = self::findById((int)$id);
        if (!$inv) Response::error('Invoice not found', 404);
        Middleware::assertOwnership($user, (int)$inv['franchise_id']);
        self::assertCanMutate($user, $inv);

        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM invoice_payments WHERE id = ? AND invoice_id = ?');
        $stmt->execute([(int)$paymentId, (int)$id]);
        if (!$stmt->fetch()) Response::error('Payment entry not found', 404);

        $db->beginTransaction();
        try {
            $db->prepare('DELETE FROM invoice_payments WHERE id = ?')->execute([(int)$paymentId]);

            $sum = $db->prepare('SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE invoice_id = ?');
            $sum->execute([(int)$id]);
            $received = round((float)$sum->fetchColumn(), 2);
            $total    = round((float)$inv['total_amount'], 2);
            $status   = $received <= 0 ? 'unpaid' : ($received >= $total - 0.009 ? 'paid' : 'partial');

            $db->prepare('UPDATE invoices SET amount_received = ?, payment_status = ?, paid_at = ? WHERE id = ?')
               ->execute([$received, $status, $status === 'paid' ? date('Y-m-d H:i:s') : null, (int)$id]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        $invoice = self::findById((int)$id);
        $invoice['payments'] = self::fetchPayments($db, (int)$id);
        Response::success($invoice, 'Payment entry removed');
    }

    private static function fetchPayments(PDO $db, int $invoiceId): array {
        $stmt = $db->prepare('SELECT p.*, u.name AS recorded_by
            FROM invoice_payments p
            LEFT JOIN franchise_users u ON u.id = p.created_by
            WHERE p.invoice_id = ? ORDER BY p.paid_on ASC, p.id ASC');
        $stmt->execute([$invoiceId]);
        return $stmt->fetchAll();
    }

public static function cancel(string $id): void {
    $user = Middleware::requireAuth();
    $inv  = self::findById((int)$id);

    if (!$inv) {
        Response::error('Invoice not found', 404);
    }

    Middleware::assertOwnership($user, (int)$inv['franchise_id']);
    self::assertCanMutate($user, $inv);

    if (($inv['invoice_status'] ?? 'active') === 'cancelled') {
        Response::error('This invoice is already cancelled', 422);
    }

    if (!in_array($inv['payment_status'], ['unpaid', 'partial'], true)) {
        Response::error('Only unpaid or partially paid invoices can be cancelled', 422);
    }

    $db = Database::getInstance();

    $db->prepare("
        UPDATE invoices
        SET invoice_status = 'cancelled'
        WHERE id = ?
    ")->execute([$id]);

    Response::success(
        self::findById((int)$id),
        'Invoice cancelled successfully'
    );
}

    public static function pdf(string $id): void {
        $user = Middleware::requireAuth();
        $inv  = self::findById((int)$id);
        if (!$inv) Response::error('Invoice not found', 404);
        Middleware::assertOwnership($user, (int)$inv['franchise_id']);

        $db    = Database::getInstance();
        $fStmt = $db->prepare('SELECT * FROM franchises WHERE id = ?');
        $fStmt->execute([$inv['franchise_id']]);
        $fr = $fStmt->fetch();

        $cStmt = $db->prepare('SELECT * FROM clients WHERE id = ?');
        $cStmt->execute([$inv['client_id']]);
        $cl = $cStmt->fetch();

        $content = PdfGenerator::invoice($inv, $fr, $cl);

        if (substr($content, 0, 4) === '%PDF') {
            header('Content-Type: application/pdf');
            $filename = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $cl['name']) . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $inv['invoice_no']) . '.pdf';
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo $content;
        } else {
            header('Content-Type: text/html; charset=UTF-8');
            echo $content;
        }
        exit;
    }

    private static function findById(int $id): ?array {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT i.*, c.name AS client_name, c.client_ref_no, c.pan, c.gst,
            f.co_name AS franchise_name, f.alpha_code,
            ROUND(i.total_amount - i.amount_received, 2) AS outstanding_amount,
            CASE WHEN i.due_date < CURDATE() AND i.payment_status != \'paid\' THEN 1 ELSE 0 END AS is_overdue
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            JOIN franchises f ON f.id = i.franchise_id
            WHERE i.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch() ?: null;
        if ($row) {
            $row['service_items'] = BillingCalculator::decodeItems($row);
        }
        return $row;
    }

    private static function assertCanMutate(array $user, array $invoice): void {
        if ($user['role'] === 'super_admin' && (int)$invoice['franchise_id'] !== (int)$user['franchise_id']) {
            Response::error('Super admin cannot edit or record payment for franchise invoices', 403);
        }
    }
}
