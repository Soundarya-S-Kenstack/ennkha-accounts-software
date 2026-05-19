<?php
class InvoiceController {
    public static function index(): void {
        $user     = Middleware::requireAuth();
        $db       = Database::getInstance();
        $franchId = Middleware::scopedFranchiseId($user);
        $status   = Request::query('payment_status', '');
        $clientId = (int) Request::query('client_id', 0);
        $page     = max(1, (int) Request::query('page', 1));
        $limit    = min(100, max(10, (int) Request::query('limit', 20)));
        $offset   = ($page - 1) * $limit;

        $where  = ['1=1'];
        $params = [];
        if ($franchId) {
            $where[]  = 'i.franchise_id = ?';
            $params[] = $franchId;
        }
        if ($status) {
            $where[]  = 'i.payment_status = ?';
            $params[] = $status;
        }
        if ($clientId) {
            $where[]  = 'i.client_id = ?';
            $params[] = $clientId;
        }
        $ws = implode(' AND ', $where);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM invoices i WHERE $ws");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $db->prepare("SELECT i.*, c.name AS client_name, c.client_ref_no, f.co_name AS franchise_name,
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

        $franchId = $user['role'] === 'super_admin'
            ? (int)($data['franchise_id'] ?? 0)
            : (int)$user['franchise_id'];

        if (!$franchId) Response::error('franchise_id required', 422);
        if (empty($data['client_id'])) Response::error('client_id required', 422);
        if (empty($data['amount'])) Response::error('amount required', 422);

        $stmt = $db->prepare('SELECT alpha_code FROM franchises WHERE id = ?');
        $stmt->execute([$franchId]);
        $fr = $stmt->fetch();
        if (!$fr) Response::error('Franchise not found', 404);

        $amount     = (float)$data['amount'];
        $taxPercent = (float)($data['tax_percent'] ?? 0);
        $taxAmount  = ($amount * $taxPercent) / 100;
        $total      = $amount + $taxAmount;

        $seq   = CodeGenerator::nextInvoiceSeq($franchId);
        $invNo = CodeGenerator::invoiceNo($fr['alpha_code'], $seq);

        $stmt = $db->prepare('INSERT INTO invoices
            (franchise_id, client_id, quotation_id, invoice_no, service_type, description,
             amount, tax_percent, tax_amount, total_amount, payment_status, payment_method, due_date, created_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $franchId,
            (int)$data['client_id'],
            !empty($data['quotation_id']) ? (int)$data['quotation_id'] : null,
            $invNo,
            $data['service_type'] ?? null,
            $data['description'] ?? null,
            $amount,
            $taxPercent,
            $taxAmount,
            $total,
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
        Response::success($inv);
    }

    public static function update(string $id): void {
        $user = Middleware::requireAuth();
        $inv  = self::findById((int)$id);
        if (!$inv) Response::error('Invoice not found', 404);
        Middleware::assertOwnership($user, (int)$inv['franchise_id']);

        if ($inv['payment_status'] === 'paid') Response::error('Cannot edit a paid invoice', 422);

        $data   = Request::body();
        $db     = Database::getInstance();
        $sets   = [];
        $params = [];

        $editable = ['service_type','description','due_date','payment_method'];
        foreach ($editable as $f) {
            if (array_key_exists($f, $data)) {
                $sets[]   = "$f = ?";
                $params[] = $data[$f];
            }
        }
        if (array_key_exists('amount', $data) || array_key_exists('tax_percent', $data)) {
            $amount     = array_key_exists('amount', $data) ? (float)$data['amount'] : (float)$inv['amount'];
            $taxPercent = array_key_exists('tax_percent', $data) ? (float)$data['tax_percent'] : (float)$inv['tax_percent'];
            $taxAmount  = $amount * $taxPercent / 100;
            $total      = $amount + $taxAmount;
            $sets[]   = 'amount = ?';       $params[] = $amount;
            $sets[]   = 'tax_percent = ?';  $params[] = $taxPercent;
            $sets[]   = 'tax_amount = ?';   $params[] = $taxAmount;
            $sets[]   = 'total_amount = ?'; $params[] = $total;
        }
        if (empty($sets)) Response::error('No fields to update', 422);
        $params[] = (int)$id;
        $db->prepare('UPDATE invoices SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
        Response::success(self::findById((int)$id), 'Invoice updated');
    }

    public static function recordPayment(string $id): void {
        $user = Middleware::requireAuth();
        $inv  = self::findById((int)$id);
        if (!$inv) Response::error('Invoice not found', 404);
        Middleware::assertOwnership($user, (int)$inv['franchise_id']);

        if ($inv['payment_status'] === 'paid') Response::error('Invoice already fully paid', 409);

        $data   = Request::body();
        $method = $data['payment_method'] ?? $inv['payment_method'];
        $full   = (bool)($data['full_payment'] ?? true);

        $db = Database::getInstance();
        if ($full) {
            $db->prepare("UPDATE invoices SET payment_status = 'paid', payment_method = ?, paid_at = NOW() WHERE id = ?")
               ->execute([$method, $id]);
        } else {
            $db->prepare("UPDATE invoices SET payment_status = 'partial', payment_method = ? WHERE id = ?")
               ->execute([$method, $id]);
        }

        Response::success(self::findById((int)$id), 'Payment recorded');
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
            header('Content-Disposition: attachment; filename="invoice_' . $inv['invoice_no'] . '.pdf"');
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
            CASE WHEN i.due_date < CURDATE() AND i.payment_status != \'paid\' THEN 1 ELSE 0 END AS is_overdue
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            JOIN franchises f ON f.id = i.franchise_id
            WHERE i.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
