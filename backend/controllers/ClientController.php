<?php
class ClientController {
    public static function index(): void {
        $user     = Middleware::requireAuth();
        $db       = Database::getInstance();
        $search   = trim(Request::query('search', ''));
        $page     = max(1, (int) Request::query('page', 1));
        $limit    = min(100, max(10, (int) Request::query('limit', 20)));
        $offset   = ($page - 1) * $limit;
        $franchId = Middleware::scopedFranchiseId($user);

        $where  = ['1=1'];
        $params = [];
        if ($franchId) {
            $where[]  = 'c.franchise_id = ?';
            $params[] = $franchId;
        }
        if ($search) {
            $where[]  = '(c.name LIKE ? OR c.pan LIKE ? OR c.gst LIKE ? OR c.client_ref_no LIKE ? OR c.mobile LIKE ?)';
            $s = "%$search%";
            $params = array_merge($params, [$s, $s, $s, $s, $s]);
        }
        $ws = implode(' AND ', $where);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM clients c WHERE $ws");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $db->prepare("SELECT c.*, f.co_name AS franchise_name FROM clients c
            JOIN franchises f ON f.id = c.franchise_id
            WHERE $ws ORDER BY c.name ASC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Never expose encrypted IT password in list
        foreach ($rows as &$row) unset($row['it_password']);

        Response::paginated($rows, $total, $page, $limit);
    }

    public static function store(): void {
        $user = Middleware::requireAuth();
        $data = Request::body();
        $db   = Database::getInstance();

        $franchId = $user['role'] === 'super_admin'
            ? (int)($data['franchise_id'] ?? 0)
            : (int)$user['franchise_id'];

        if (!$franchId) Response::error('franchise_id required', 422);
        if (empty($data['name'])) Response::error('Client name required', 422);

        // Validate PAN uniqueness within franchise
        if (!empty($data['pan'])) {
            $stmt = $db->prepare('SELECT id FROM clients WHERE pan = ? AND franchise_id = ?');
            $stmt->execute([$data['pan'], $franchId]);
            if ($stmt->fetch()) Response::error('A client with this PAN already exists in this franchise', 409);
        }

        // Get franchise info for code generation
        $stmt = $db->prepare('SELECT alpha_code, franchise_no FROM franchises WHERE id = ?');
        $stmt->execute([$franchId]);
        $fr = $stmt->fetch();
        if (!$fr) Response::error('Franchise not found', 404);

        $enrolNo     = CodeGenerator::nextEnrolNo($franchId);
        $clientRefNo = CodeGenerator::clientRefNo($data['name'], $enrolNo, $fr['alpha_code'], $fr['franchise_no']);

        $itPassword = null;
        if (!empty($data['it_password'])) {
            $itPassword = CodeGenerator::encryptItPassword($data['it_password']);
        }

        $stmt = $db->prepare('INSERT INTO clients
            (franchise_id, client_ref_no, enrol_no, first_letter, type_of_org, name,
             date_of_birth, pan, aadhaar, tan, gst,
             address_line1, address_line2, address_line3, district, state, country, pin_code,
             mobile, email, it_password, reference_note)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');

        $stmt->execute([
            $franchId,
            $clientRefNo,
            sprintf('%03d', $enrolNo),
            strtoupper($data['name'][0] ?? 'X'),
            $data['type_of_org'] ?? null,
            $data['name'],
            $data['date_of_birth'] ?? null,
            strtoupper($data['pan'] ?? '') ?: null,
            $data['aadhaar'] ?? null,
            strtoupper($data['tan'] ?? '') ?: null,
            strtoupper($data['gst'] ?? '') ?: null,
            $data['address_line1'] ?? null,
            $data['address_line2'] ?? null,
            $data['address_line3'] ?? null,
            $data['district'] ?? null,
            $data['state'] ?? null,
            $data['country'] ?? 'India',
            $data['pin_code'] ?? null,
            $data['mobile'] ?? null,
            $data['email'] ?? null,
            $itPassword,
            $data['reference_note'] ?? null,
        ]);

        $id  = (int) $db->lastInsertId();
        $row = self::findById($id);
        unset($row['it_password']);
        Response::success($row, 'Client created', 201);
    }

    public static function show(string $id): void {
        $user   = Middleware::requireAuth();
        $client = self::findById((int)$id);
        if (!$client) Response::error('Client not found', 404);
        Middleware::assertOwnership($user, (int)$client['franchise_id']);

        // Decrypt IT password only for authorized users
        if ($client['it_password']) {
            $client['it_password'] = CodeGenerator::decryptItPassword($client['it_password']);
        }

        // Attach history counts
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT COUNT(*) FROM quotations WHERE client_id = ?');
        $stmt->execute([$id]);
        $client['quotation_count'] = (int)$stmt->fetchColumn();

        $stmt = $db->prepare('SELECT COUNT(*) FROM invoices WHERE client_id = ?');
        $stmt->execute([$id]);
        $client['invoice_count'] = (int)$stmt->fetchColumn();

        Response::success($client);
    }

    public static function update(string $id): void {
        $user   = Middleware::requireAuth();
        $client = self::findById((int)$id);
        if (!$client) Response::error('Client not found', 404);
        Middleware::assertOwnership($user, (int)$client['franchise_id']);

        $data   = Request::body();
        $db     = Database::getInstance();

        $allowed = ['type_of_org','name','date_of_birth','pan','aadhaar','tan','gst',
                    'address_line1','address_line2','address_line3','district','state','country',
                    'pin_code','mobile','email','reference_note'];
        $sets   = [];
        $params = [];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $sets[]   = "$f = ?";
                $params[] = $data[$f];
            }
        }
        if (!empty($data['it_password'])) {
            $sets[]   = 'it_password = ?';
            $params[] = CodeGenerator::encryptItPassword($data['it_password']);
        }
        if (empty($sets)) Response::error('No fields to update', 422);
        $params[] = (int)$id;
        $db->prepare('UPDATE clients SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

        $row = self::findById((int)$id);
        unset($row['it_password']);
        Response::success($row, 'Client updated');
    }

    public static function history(string $id): void {
        $user   = Middleware::requireAuth();
        $client = self::findById((int)$id);
        if (!$client) Response::error('Client not found', 404);
        Middleware::assertOwnership($user, (int)$client['franchise_id']);

        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM quotations WHERE client_id = ? ORDER BY created_at DESC');
        $stmt->execute([$id]);
        $quotations = $stmt->fetchAll();

        $stmt = $db->prepare('SELECT * FROM invoices WHERE client_id = ? ORDER BY created_at DESC');
        $stmt->execute([$id]);
        $invoices = $stmt->fetchAll();

        Response::success(['quotations' => $quotations, 'invoices' => $invoices]);
    }

    private static function findById(int $id): ?array {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT c.*, f.co_name AS franchise_name, f.alpha_code, f.franchise_no FROM clients c JOIN franchises f ON f.id = c.franchise_id WHERE c.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
