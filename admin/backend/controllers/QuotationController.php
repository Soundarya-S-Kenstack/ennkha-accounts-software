<?php
class QuotationController {
    public static function index(): void {
        $user     = Middleware::requireAuth();
        $db       = Database::getInstance();
        $franchId = Middleware::scopedFranchiseId($user);
        $status   = Request::query('status', '');
        $clientId = (int) Request::query('client_id', 0);
        $createdBy = (int) Request::query('created_by', 0);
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
        // My Quotations: Super Admin sees only quotations created by themselves.
// Franchise Quotations: retain the existing franchise-wide listing.
if ($user['role'] === 'super_admin' && (int) Request::query('my', 0) === 1) {
    // My Quotations: restrict to the logged-in admin's own franchise.
    $where[]  = 'q.franchise_id = ?';
    $params[] = (int) $user['franchise_id'];
} elseif ($user['role'] === 'super_admin' && $createdBy) {
    // Optional created_by filter for other authorized views.
    $where[]  = 'q.created_by = ?';
    $params[] = $createdBy;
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
            // Draft (not yet saved) clients are matched through draft_client
            $where[]  = '(q.quotation_no LIKE ? OR c.name LIKE ? OR q.service_type LIKE ? OR CAST(q.service_items AS CHAR) LIKE ?
                          OR CAST(q.draft_client AS CHAR) LIKE ?)';
            $s        = "%$search%";
            $params   = [...$params, $s, $s, $s, $s, $s];
        }
        if ($fy = trim((string) Request::query('financial_year', ''))) {
            $where[]  = 'q.financial_year = ?';
            $params[] = $fy;
        }
        $ws = implode(' AND ', $where);

        // LEFT JOIN: a quotation for a fresh client has no clients row yet
        $countStmt = $db->prepare("SELECT COUNT(*) FROM quotations q LEFT JOIN clients c ON c.id = q.client_id WHERE $ws");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $db->prepare("SELECT q.*, c.name AS client_name, c.client_ref_no, f.co_name AS franchise_name
            FROM quotations q
            LEFT JOIN clients c ON c.id = q.client_id
            JOIN franchises f ON f.id = q.franchise_id
            WHERE $ws ORDER BY q.created_at DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);

        Response::paginated(array_map([self::class, 'withDraftClient'], $stmt->fetchAll()), $total, $page, $limit);
    }

    public static function store(): void {
        $user = Middleware::requireAuth();
        $data = Request::body();
        $db   = Database::getInstance();

        // A quotation is raised either against an existing client or against a
        // fresh one captured inline. The inline client stays in draft_client and
        // is only written to Client Master once the quotation is accepted.
        $clientId    = !empty($data['client_id']) ? (int)$data['client_id'] : null;
        $draftClient = self::sanitizeDraftClient($data['draft_client'] ?? null);

        if (!$clientId && !$draftClient) {
            Response::error('Select an existing client or enter new client details', 422);
        }

        if ($clientId) {
            $cStmt = $db->prepare('SELECT franchise_id FROM clients WHERE id = ?');
            $cStmt->execute([$clientId]);
            $clientRow = $cStmt->fetch();
            if (!$clientRow) Response::error('Client not found', 404);
            $franchId    = (int)$clientRow['franchise_id'];
            $draftClient = null;
        } else {
            // A new client belongs to the franchise raising the quotation
            $franchId = (int)$user['franchise_id'];
        }
        if (!$franchId) Response::error('franchise_id required', 422);
        Middleware::assertOwnership($user, $franchId);

        $items = BillingCalculator::sanitizeItems($data);
        if (empty($items)) Response::error('At least one service item is required', 422);
        $totals = BillingCalculator::totals($items, $data['discount_amount'] ?? 0);

        $financialYear = trim((string)($data['financial_year'] ?? '')) ?: Validator::currentFinancialYear();
        if (!Validator::isFinancialYear($financialYear)) {
            Response::error('Validation failed', 422, ['financial_year' => 'Financial year must look like 2025-26']);
        }

        $stmt = $db->prepare('SELECT alpha_code FROM franchises WHERE id = ?');
        $stmt->execute([$franchId]);
        $fr = $stmt->fetch();
        if (!$fr) Response::error('Franchise not found', 404);

        $seq    = CodeGenerator::nextQuotationSeq($franchId);
        $qtNo   = CodeGenerator::quotationNo($fr['alpha_code'], $seq);
        $status = in_array($data['status'] ?? '', ['draft','sent','accepted','rejected']) ? $data['status'] : 'draft';

        $db->beginTransaction();
        try {
            // Created directly as accepted → promote the draft client immediately
            if ($draftClient && $status === 'accepted') {
                $clientId    = self::promoteDraftClient($db, $franchId, $draftClient);
                $draftClient = null;
            }

            $stmt = $db->prepare('INSERT INTO quotations
                (franchise_id, client_id, draft_client, quotation_no, financial_year, service_type, description, terms_conditions,
                 service_items, amount, tax_percent, tax_amount, discount_amount, total_amount, status, valid_until, created_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([
                $franchId,
                $clientId,
                $draftClient ? json_encode($draftClient, JSON_UNESCAPED_SLASHES) : null,
                $qtNo,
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
                $status,
                $data['valid_until'] ?? null,
                $user['user_id'],
            ]);
            $id = (int) $db->lastInsertId();
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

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

        // Accepting a quotation promotes its draft client into Client Master.
        $newStatus     = null;
        $promotedId    = null;
        if (array_key_exists('status', $data) && in_array($data['status'], ['draft','sent','accepted','rejected'])) {
            $newStatus = $data['status'];
            $sets[] = 'status = ?'; $params[] = $newStatus;
        }
        if (array_key_exists('terms_conditions', $data)) { $sets[] = 'terms_conditions = ?'; $params[] = $data['terms_conditions']; }

        if (array_key_exists('financial_year', $data)) {
            $fy = trim((string)$data['financial_year']);
            if ($fy !== '' && !Validator::isFinancialYear($fy)) {
                Response::error('Validation failed', 422, ['financial_year' => 'Financial year must look like 2025-26']);
            }
            $sets[] = 'financial_year = ?'; $params[] = $fy ?: null;
        }

        // Allow editing the still-unsaved client details
        if (array_key_exists('draft_client', $data) && !$qt['client_id']) {
            $draft = self::sanitizeDraftClient($data['draft_client']);
            if ($draft) { $sets[] = 'draft_client = ?'; $params[] = json_encode($draft, JSON_UNESCAPED_SLASHES); }
        }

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

        $db->beginTransaction();
        try {
            // Acceptance is the point at which a fresh client becomes permanent.
            if ($newStatus === 'accepted' && empty($qt['client_id'])) {
                $draft = self::sanitizeDraftClient($qt['draft_client'] ?? null);
                if (!$draft) {
                    Response::error('This quotation has no client details to save', 422);
                }
                $promotedId = self::promoteDraftClient($db, (int)$qt['franchise_id'], $draft);
                $sets[]     = 'client_id = ?';    $params[] = $promotedId;
                $sets[]     = 'draft_client = ?'; $params[] = null;
            }

            $params[] = (int)$id;
            $db->prepare('UPDATE quotations SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        $message = $promotedId ? 'Quotation accepted — client saved to Client Master' : 'Quotation updated';
        Response::success(self::findById((int)$id), $message);
    }

    /**
     * Normalizes and validates inline client details captured on a quotation.
     * Returns null when nothing usable was supplied.
     */
    private static function sanitizeDraftClient(mixed $raw): ?array {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : null;
        }
        if (!is_array($raw)) return null;

        $name = trim((string)($raw['name'] ?? ''));
        if ($name === '') return null;

        $fields = ['type_of_org','date_of_incorporation','pan','aadhaar','tan','gst',
                   'address_line1','address_line2','address_line3','district','state',
                   'country','pin_code','mobile','email','reference_note'];
        $draft = ['name' => $name];
        foreach ($fields as $f) {
            $value = trim((string)($raw[$f] ?? ''));
            if ($value !== '') {
                $draft[$f] = in_array($f, ['pan','tan','gst'], true) ? Validator::normalize($value) : $value;
            }
        }

        [$gstins, $gstErrors] = Validator::gstinList($raw['gstins'] ?? []);
        Validator::failIfErrors(array_merge(Validator::clientFields($draft), $gstErrors));
        if ($gstins) $draft['gstins'] = $gstins;

        return $draft;
    }

    /**
     * Writes a draft client into Client Master. When the PAN already belongs to
     * a client in this franchise, that existing client is reused instead.
     */
    private static function promoteDraftClient(PDO $db, int $franchiseId, array $draft): int {
        if (!empty($draft['pan'])) {
            $stmt = $db->prepare('SELECT id FROM clients WHERE pan = ? AND franchise_id = ?');
            $stmt->execute([$draft['pan'], $franchiseId]);
            $existing = $stmt->fetch();
            if ($existing) return (int)$existing['id'];
        }

        $stmt = $db->prepare('SELECT alpha_code, franchise_no FROM franchises WHERE id = ?');
        $stmt->execute([$franchiseId]);
        $fr = $stmt->fetch();
        if (!$fr) Response::error('Franchise not found', 404);

        $enrolNo     = CodeGenerator::nextEnrolNo($franchiseId);
        $clientRefNo = CodeGenerator::clientRefNo($draft['name'], $enrolNo, $fr['alpha_code'], $fr['franchise_no']);

        $gstins     = $draft['gstins'] ?? [];
        $primaryGst = null;
        foreach ($gstins as $row) {
            if (!empty($row['is_primary'])) { $primaryGst = $row['gstin']; break; }
        }
        $primaryGst = $primaryGst ?? ($gstins[0]['gstin'] ?? ($draft['gst'] ?? null));

        $stmt = $db->prepare('INSERT INTO clients
            (franchise_id, client_ref_no, enrol_no, first_letter, type_of_org, name,
             date_of_incorporation, pan, aadhaar, tan, gst,
             address_line1, address_line2, address_line3, district, state, country, pin_code,
             mobile, email, reference_note)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $franchiseId,
            $clientRefNo,
            sprintf('%03d', $enrolNo),
            strtoupper($draft['name'][0]),
            $draft['type_of_org'] ?? null,
            $draft['name'],
            $draft['date_of_incorporation'] ?? null,
            $draft['pan'] ?? null,
            $draft['aadhaar'] ?? null,
            $draft['tan'] ?? null,
            $primaryGst,
            $draft['address_line1'] ?? null,
            $draft['address_line2'] ?? null,
            $draft['address_line3'] ?? null,
            $draft['district'] ?? null,
            $draft['state'] ?? null,
            $draft['country'] ?? 'India',
            $draft['pin_code'] ?? null,
            $draft['mobile'] ?? null,
            $draft['email'] ?? null,
            $draft['reference_note'] ?? null,
        ]);
        $clientId = (int)$db->lastInsertId();

        if ($gstins) {
            $ins = $db->prepare('INSERT INTO client_gstins (client_id, gstin, state_code, trade_name, is_primary) VALUES (?,?,?,?,?)');
            foreach ($gstins as $row) {
                $ins->execute([$clientId, $row['gstin'], $row['state_code'], $row['trade_name'], $row['gstin'] === $primaryGst ? 1 : 0]);
            }
        }

        return $clientId;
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

        $db->beginTransaction();
        try {
            // Converting implies acceptance, so a draft client is saved now.
            $clientId = $qt['client_id'] ? (int)$qt['client_id'] : null;
            if (!$clientId) {
                $draft = self::sanitizeDraftClient($qt['draft_client'] ?? null);
                if (!$draft) Response::error('This quotation has no client details to save', 422);
                $clientId = self::promoteDraftClient($db, (int)$qt['franchise_id'], $draft);
            }

            $stmt = $db->prepare('INSERT INTO invoices
                (franchise_id, client_id, quotation_id, invoice_no, financial_year, service_type, description, terms_conditions,
                 service_items, amount, tax_percent, tax_amount, discount_amount, total_amount, payment_status, due_date, created_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([
                $qt['franchise_id'],
                $clientId,
                $qt['id'],
                $invNo,
                $qt['financial_year'] ?? Validator::currentFinancialYear(),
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

            // Mark quotation as converted and attach the now-saved client
            $db->prepare('UPDATE quotations SET status = ?, client_id = ?, draft_client = NULL WHERE id = ?')
               ->execute(['converted', $clientId, $id]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        Response::success(['invoice_id' => $invId, 'invoice_no' => $invNo], 'Converted to invoice', 201);
    }


public static function cancel(string $id): void {
    $user = Middleware::requireAuth();
    $qt = self::findById((int)$id);

    if (!$qt) {
        Response::error('Quotation not found', 404);
    }

    Middleware::assertOwnership($user, (int)$qt['franchise_id']);
    self::assertCanMutate($user, $qt);

    if (in_array($qt['status'], ['converted', 'rejected', 'cancelled'])) {
        Response::error('This quotation cannot be cancelled', 422);
    }

    $db = Database::getInstance();
    $db->prepare("UPDATE quotations SET status = 'cancelled' WHERE id = ?")
       ->execute([$id]);

    Response::success(self::findById((int)$id), 'Quotation cancelled successfully');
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

        // A quotation for an unsaved client renders straight from draft_client
        if ($qt['client_id']) {
            $cStmt = $db->prepare('SELECT * FROM clients WHERE id = ?');
            $cStmt->execute([$qt['client_id']]);
            $cl = $cStmt->fetch();
            $cl['gstins'] = ClientController::fetchGstins($db, (int)$qt['client_id']);
        } else {
            $cl = ($qt['draft_client'] ?? []) + ['client_ref_no' => 'Not yet saved'];
        }

        $content = PdfGenerator::quotation($qt, $fr, $cl);

        if (substr($content, 0, 4) !== '%PDF') {
    Response::error('PDF generation failed. Please ensure TCPDF is installed.', 500);
}

header('Content-Type: application/pdf');

$filename = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $cl['name'] ?? 'Client')
    . '_' .
    preg_replace('/[^a-zA-Z0-9_\-]/', '_', $qt['quotation_no'])
    . '.pdf';

header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($content));

echo $content;
exit;
    }

    private static function findById(int $id): ?array {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT q.*, c.name AS client_name, c.client_ref_no, f.co_name AS franchise_name, f.alpha_code
            FROM quotations q
            LEFT JOIN clients c ON c.id = q.client_id
            JOIN franchises f ON f.id = q.franchise_id
            WHERE q.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch() ?: null;
        if ($row) {
            $row['service_items'] = BillingCalculator::decodeItems($row);
            $row = self::withDraftClient($row);
        }
        return $row;
    }

    /**
     * Decodes draft_client and surfaces its name so list views can render a
     * client label whether the client is saved or still a draft.
     */
    private static function withDraftClient(array $row): array {
        $draft = $row['draft_client'] ?? null;
        if (is_string($draft) && $draft !== '') {
            $decoded = json_decode($draft, true);
            $row['draft_client'] = is_array($decoded) ? $decoded : null;
        }
        if (empty($row['client_id']) && !empty($row['draft_client']['name'])) {
            $row['client_name']   = $row['draft_client']['name'];
            $row['client_ref_no'] = 'Unsaved';
            $row['is_draft_client'] = true;
        } else {
            $row['is_draft_client'] = false;
        }
        return $row;
    }

    private static function assertCanMutate(array $user, array $quotation): void {
        if ($user['role'] === 'super_admin' && (int)$quotation['franchise_id'] !== (int)$user['franchise_id']) {
            Response::error('Super admin cannot edit or convert franchise quotations', 403);
        }
    }
}
