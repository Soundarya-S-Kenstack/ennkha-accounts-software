<?php
class QuotationController {
    public static function index(): void {
        $user     = Middleware::requireAuth();
        $db       = Database::getInstance();
        $franchId = Middleware::scopedFranchiseId($user);
        $status   = Request::query('status', '');
        $clientId = (int) Request::query('client_id', 0);
        $search   = trim(Request::query('search', ''));
        $page     = max(1, (int) Request::query('page', 1));
        $limit    = min(100, max(10, (int) Request::query('limit', 20)));
        $offset   = ($page - 1) * $limit;

        $where  = ['1=1'];
        $params = [];
        if ($franchId) {
            $where[]  = 'q.franchise_id = ?';
            $params[] = $franchId;
        }
        if ($status) {
            $where[]  = 'q.status = ?';
            $params[] = $status;
        }
        if ($clientId) {
            $where[]  = 'q.client_id = ?';
            $params[] = $clientId;
        }
        if ($search) {
            $where[]  = '(q.quotation_no LIKE ? OR c.name LIKE ? OR q.service_type LIKE ? OR CAST(q.service_items AS CHAR) LIKE ?)';
            $s        = "%$search%";
            $params   = [...$params, $s, $s, $s, $s];
        }
        $ws = implode(' AND ', $where);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM quotations q JOIN clients c ON c.id = q.client_id WHERE $ws");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $db->prepare("SELECT q.*, c.name AS client_name, c.client_ref_no, f.co_name AS franchise_name
            FROM quotations q
            JOIN clients c ON c.id = q.client_id
            JOIN franchises f ON f.id = q.franchise_id
            WHERE $ws ORDER BY q.created_at DESC LIMIT $limit OFFSET $offset");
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

        $seq    = CodeGenerator::nextQuotationSeq($franchId);
        $qtNo   = CodeGenerator::quotationNo($fr['alpha_code'], $seq);

        $stmt = $db->prepare('INSERT INTO quotations
            (franchise_id, client_id, quotation_no, service_type, description, terms_conditions,
             service_items, amount, tax_percent, tax_amount, discount_amount, total_amount, status, valid_until, created_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $franchId,
            (int)$data['client_id'],
            $qtNo,
            BillingCalculator::serviceType($items),
            BillingCalculator::description($items),
            $data['terms_conditions'] ?? null,
            BillingCalculator::encodeItems($items),
            $totals['amount'],
            $totals['tax_percent'],
            $totals['tax_amount'],
            $totals['discount_amount'],
            $totals['total_amount'],
            $data['status'] ?? 'draft',
            $data['valid_until'] ?? null,
            $user['user_id'],
        ]);

        $id  = (int) $db->lastInsertId();
        Response::success(self::findById($id), 'Quotation created', 201);
    }

    public static function show(string $id): void {
        $user = Middleware::requireAuth();
        $qt   = self::findById((int)$id);
        if (!$qt) Response::error('Quotation not found', 404);
        Middleware::assertOwnership($user, (int)$qt['franchise_id']);
        Response::success($qt);
    }

    public static function update(string $id): void {
        $user = Middleware::requireAuth();
        $qt   = self::findById((int)$id);
        if (!$qt) Response::error('Quotation not found', 404);
        Middleware::assertOwnership($user, (int)$qt['franchise_id']);
        self::assertCanMutate($user, $qt);

        if ($qt['status'] === 'converted') Response::error('Cannot edit a converted quotation', 422);

        $data   = Request::body();
        $db     = Database::getInstance();
        $sets   = [];
        $params = [];

        if (array_key_exists('valid_until', $data))   { $sets[] = 'valid_until = ?';   $params[] = $data['valid_until']; }
        if (array_key_exists('status', $data))        { $sets[] = 'status = ?';        $params[] = $data['status']; }
        if (array_key_exists('terms_conditions', $data)) { $sets[] = 'terms_conditions = ?'; $params[] = $data['terms_conditions']; }

        if (array_key_exists('service_items', $data) || array_key_exists('amount', $data) || array_key_exists('tax_percent', $data) || array_key_exists('discount_amount', $data)) {
            $items = BillingCalculator::sanitizeItems($data, $qt);
            if (empty($items)) Response::error('At least one service item is required', 422);
            $totals = BillingCalculator::totals($items, $data['discount_amount'] ?? ($qt['discount_amount'] ?? 0));

            $sets[] = 'service_type = ?';    $params[] = BillingCalculator::serviceType($items);
            $sets[] = 'description = ?';     $params[] = BillingCalculator::description($items);
            $sets[] = 'service_items = ?';   $params[] = BillingCalculator::encodeItems($items);
            $sets[] = 'amount = ?';          $params[] = $totals['amount'];
            $sets[] = 'tax_percent = ?';     $params[] = $totals['tax_percent'];
            $sets[] = 'tax_amount = ?';      $params[] = $totals['tax_amount'];
            $sets[] = 'discount_amount = ?'; $params[] = $totals['discount_amount'];
            $sets[] = 'total_amount = ?';    $params[] = $totals['total_amount'];
        }

        if (empty($sets)) Response::error('No fields to update', 422);
        $params[] = (int)$id;
        $db->prepare('UPDATE quotations SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
        Response::success(self::findById((int)$id), 'Quotation updated');
    }

    public static function convert(string $id): void {
        $user = Middleware::requireAuth();
        $qt   = self::findById((int)$id);
        if (!$qt) Response::error('Quotation not found', 404);
        Middleware::assertOwnership($user, (int)$qt['franchise_id']);
        self::assertCanMutate($user, $qt);

        if ($qt['status'] === 'converted') Response::error('Already converted', 409);
        if (!in_array($qt['status'], ['accepted', 'sent', 'draft'])) {
            Response::error('Quotation must be accepted/sent before converting', 422);
        }

        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT alpha_code FROM franchises WHERE id = ?');
        $stmt->execute([$qt['franchise_id']]);
        $fr = $stmt->fetch();

        $seq  = CodeGenerator::nextInvoiceSeq((int)$qt['franchise_id']);
        $invNo = CodeGenerator::invoiceNo($fr['alpha_code'], $seq);

        $data    = Request::body();
        $dueDate = $data['due_date'] ?? date('Y-m-d', strtotime('+30 days'));

        $stmt = $db->prepare('INSERT INTO invoices
            (franchise_id, client_id, quotation_id, invoice_no, service_type, description, terms_conditions,
             service_items, amount, tax_percent, tax_amount, discount_amount, total_amount, payment_status, due_date, created_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $qt['franchise_id'],
            $qt['client_id'],
            $qt['id'],
            $invNo,
            $qt['service_type'],
            $qt['description'],
            $qt['terms_conditions'] ?? null,
            BillingCalculator::encodeItems(BillingCalculator::decodeItems($qt)),
            $qt['amount'],
            $qt['tax_percent'],
            $qt['tax_amount'] ?? ($qt['amount'] * $qt['tax_percent'] / 100),
            $qt['discount_amount'] ?? 0,
            $qt['total_amount'],
            'unpaid',
            $dueDate,
            $user['user_id'],
        ]);
        $invId = (int)$db->lastInsertId();

        // Mark quotation as converted
        $db->prepare('UPDATE quotations SET status = ? WHERE id = ?')->execute(['converted', $id]);

        Response::success(['invoice_id' => $invId, 'invoice_no' => $invNo], 'Converted to invoice', 201);
    }

    public static function pdf(string $id): void {
        $user = Middleware::requireAuth();
        $qt   = self::findById((int)$id);
        if (!$qt) Response::error('Quotation not found', 404);
        Middleware::assertOwnership($user, (int)$qt['franchise_id']);

        $db     = Database::getInstance();
        $fStmt  = $db->prepare('SELECT * FROM franchises WHERE id = ?');
        $fStmt->execute([$qt['franchise_id']]);
        $fr = $fStmt->fetch();
        if ($fr && empty($fr['co_logo'])) {
            $logoStmt = $db->prepare("SELECT avatar_url FROM franchise_users
                WHERE franchise_id = ? AND avatar_url IS NOT NULL AND avatar_url != ''
                ORDER BY (role = 'franchise_admin') DESC, id ASC LIMIT 1");
            $logoStmt->execute([$qt['franchise_id']]);
            $avatar = $logoStmt->fetchColumn();
            if ($avatar) {
                $fr['logo_url'] = $avatar;
            }
        }

        $cStmt  = $db->prepare('SELECT * FROM clients WHERE id = ?');
        $cStmt->execute([$qt['client_id']]);
        $cl = $cStmt->fetch();

        $content = PdfGenerator::quotation($qt, $fr, $cl);

        // Check if TCPDF was used (binary) or HTML was returned
        if (substr($content, 0, 4) === '%PDF') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="quotation_' . $qt['quotation_no'] . '.pdf"');
            echo $content;
        } else {
            header('Content-Type: text/html; charset=UTF-8');
            echo $content;
        }
        exit;
    }

    private static function findById(int $id): ?array {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT q.*, c.name AS client_name, c.client_ref_no, f.co_name AS franchise_name, f.alpha_code
            FROM quotations q
            JOIN clients c ON c.id = q.client_id
            JOIN franchises f ON f.id = q.franchise_id
            WHERE q.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch() ?: null;
        if ($row) {
            $row['service_items'] = BillingCalculator::decodeItems($row);
        }
        return $row;
    }

    private static function assertCanMutate(array $user, array $quotation): void {
        if ($user['role'] === 'super_admin' && (int)$quotation['franchise_id'] !== (int)$user['franchise_id']) {
            Response::error('Super admin cannot edit or convert franchise quotations', 403);
        }
    }
}
