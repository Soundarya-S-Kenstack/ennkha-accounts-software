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
            // Also matches any of the client's additional GST numbers
            $where[]  = '(c.name LIKE ? OR c.pan LIKE ? OR c.gst LIKE ? OR c.client_ref_no LIKE ? OR c.mobile LIKE ?
                         OR EXISTS (SELECT 1 FROM client_gstins g WHERE g.client_id = c.id AND g.gstin LIKE ?))';
            $s = "%$search%";
            $params = array_merge($params, [$s, $s, $s, $s, $s, $s]);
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

        $franchId = (int)$user['franchise_id'];

        if (!$franchId) Response::error('franchise_id required', 422);
        if (empty($data['name'])) Response::error('Client name required', 422);

        [$gstins, $gstErrors] = Validator::gstinList($data['gstins'] ?? []);
        Validator::failIfErrors(array_merge(Validator::clientFields($data), $gstErrors));

        // The primary GSTIN mirrors into clients.gst for legacy reads
        $primaryGst = self::primaryGstin($gstins) ?? (Validator::normalize($data['gst'] ?? '') ?: null);

        // Validate PAN uniqueness within franchise
        if (!empty($data['pan'])) {
            $stmt = $db->prepare('SELECT id FROM clients WHERE pan = ? AND franchise_id = ?');
            $stmt->execute([Validator::normalize($data['pan']), $franchId]);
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

        $db->beginTransaction();
        try {
            $stmt = $db->prepare('INSERT INTO clients
                (franchise_id, client_ref_no, enrol_no, first_letter, type_of_org, name,
                 date_of_incorporation, pan, aadhaar, tan, gst,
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
                $data['date_of_incorporation'] ?? null,
                Validator::normalize($data['pan'] ?? '') ?: null,
                $data['aadhaar'] ?? null,
                Validator::normalize($data['tan'] ?? '') ?: null,
                $primaryGst,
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

            $id = (int) $db->lastInsertId();
            self::replaceGstins($db, $id, $gstins, $primaryGst);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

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

        $client['gstins'] = self::fetchGstins($db, (int)$id);

        Response::success($client);
    }

    public static function update(string $id): void {
        $user   = Middleware::requireAuth();
        $client = self::findById((int)$id);
        if (!$client) Response::error('Client not found', 404);
        Middleware::assertOwnership($user, (int)$client['franchise_id']);

        $data   = Request::body();
        $db     = Database::getInstance();

        $hasGstins = array_key_exists('gstins', $data);
        [$gstins, $gstErrors] = Validator::gstinList($data['gstins'] ?? []);
        Validator::failIfErrors(array_merge(Validator::clientFields($data), $gstErrors));

        // Reject a PAN that already belongs to another client in this franchise
        if (!empty($data['pan'])) {
            $stmt = $db->prepare('SELECT id FROM clients WHERE pan = ? AND franchise_id = ? AND id <> ?');
            $stmt->execute([Validator::normalize($data['pan']), (int)$client['franchise_id'], (int)$id]);
            if ($stmt->fetch()) Response::error('Another client with this PAN already exists in this franchise', 409);
        }

        $allowed = ['type_of_org','name','date_of_incorporation','pan','aadhaar','tan','gst',
                    'address_line1','address_line2','address_line3','district','state','country',
                    'pin_code','mobile','email','reference_note'];
        $upper  = ['pan' => true, 'tan' => true, 'gst' => true];
        $sets   = [];
        $params = [];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $sets[]   = "$f = ?";
                $params[] = isset($upper[$f]) ? (Validator::normalize($data[$f]) ?: null) : $data[$f];
            }
        }

        // Keep clients.gst mirroring the primary GSTIN whenever the list is sent
        $primaryGst = null;
        if ($hasGstins) {
            $primaryGst = self::primaryGstin($gstins);
            $sets[]     = 'gst = ?';
            $params[]   = $primaryGst;
        }

        if (!empty($data['it_password'])) {
            $sets[]   = 'it_password = ?';
            $params[] = CodeGenerator::encryptItPassword($data['it_password']);
        }
        if (empty($sets)) Response::error('No fields to update', 422);

        $db->beginTransaction();
        try {
            $params[] = (int)$id;
            $db->prepare('UPDATE clients SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
            if ($hasGstins) self::replaceGstins($db, (int)$id, $gstins, $primaryGst);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        $row = self::findById((int)$id);
        unset($row['it_password']);
        Response::success($row, 'Client updated');
    }

    /** GSTINs for one client, primary first. */
    public static function gstins(string $id): void {
        $user   = Middleware::requireAuth();
        $client = self::findById((int)$id);
        if (!$client) Response::error('Client not found', 404);
        Middleware::assertOwnership($user, (int)$client['franchise_id']);
        Response::success(self::fetchGstins(Database::getInstance(), (int)$id));
    }

    /** Appends one GSTIN to a client ("+ GST Number"). */
    public static function addGstin(string $id): void {
        $user   = Middleware::requireAuth();
        $client = self::findById((int)$id);
        if (!$client) Response::error('Client not found', 404);
        Middleware::assertOwnership($user, (int)$client['franchise_id']);

        $data  = Request::body();
        $gstin = Validator::normalize($data['gstin'] ?? '');
        if (!Validator::isGstin($gstin)) {
            Response::error('Validation failed', 422, ['gstin' => 'Invalid GSTIN — must be a valid 15-character GST number']);
        }

        $db   = Database::getInstance();
        $dupe = $db->prepare('SELECT id FROM client_gstins WHERE client_id = ? AND gstin = ?');
        $dupe->execute([(int)$id, $gstin]);
        if ($dupe->fetch()) Response::error('This GSTIN is already recorded for the client', 409);

        $existing  = self::fetchGstins($db, (int)$id);
        $isPrimary = empty($existing) || !empty($data['is_primary']) ? 1 : 0;

        $db->beginTransaction();
        try {
            if ($isPrimary) {
                $db->prepare('UPDATE client_gstins SET is_primary = 0 WHERE client_id = ?')->execute([(int)$id]);
            }
            $db->prepare('INSERT INTO client_gstins (client_id, gstin, state_code, trade_name, is_primary) VALUES (?,?,?,?,?)')
               ->execute([(int)$id, $gstin, substr($gstin, 0, 2), trim((string)($data['trade_name'] ?? '')) ?: null, $isPrimary]);
            if ($isPrimary) {
                $db->prepare('UPDATE clients SET gst = ? WHERE id = ?')->execute([$gstin, (int)$id]);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        Response::success(self::fetchGstins($db, (int)$id), 'GST number added', 201);
    }

    /** Removes one GSTIN; promotes the next one to primary if needed. */
    public static function deleteGstin(string $id, string $gstinId): void {
        $user   = Middleware::requireAuth();
        $client = self::findById((int)$id);
        if (!$client) Response::error('Client not found', 404);
        Middleware::assertOwnership($user, (int)$client['franchise_id']);

        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM client_gstins WHERE id = ? AND client_id = ?');
        $stmt->execute([(int)$gstinId, (int)$id]);
        $row = $stmt->fetch();
        if (!$row) Response::error('GST number not found', 404);

        $db->beginTransaction();
        try {
            $db->prepare('DELETE FROM client_gstins WHERE id = ?')->execute([(int)$gstinId]);

            if ((int)$row['is_primary'] === 1) {
                $next = $db->prepare('SELECT id, gstin FROM client_gstins WHERE client_id = ? ORDER BY id ASC LIMIT 1');
                $next->execute([(int)$id]);
                $promoted = $next->fetch();
                if ($promoted) {
                    $db->prepare('UPDATE client_gstins SET is_primary = 1 WHERE id = ?')->execute([(int)$promoted['id']]);
                }
                $db->prepare('UPDATE clients SET gst = ? WHERE id = ?')
                   ->execute([$promoted['gstin'] ?? null, (int)$id]);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        Response::success(self::fetchGstins($db, (int)$id), 'GST number removed');
    }

    private static function primaryGstin(array $gstins): ?string {
        foreach ($gstins as $row) {
            if (!empty($row['is_primary'])) return $row['gstin'];
        }
        return $gstins[0]['gstin'] ?? null;
    }

    public static function fetchGstins(PDO $db, int $clientId): array {
        $stmt = $db->prepare('SELECT id, gstin, state_code, trade_name, is_primary
            FROM client_gstins WHERE client_id = ? ORDER BY is_primary DESC, id ASC');
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }

    /** Replaces a client's GSTIN set with the supplied list. */
    private static function replaceGstins(PDO $db, int $clientId, array $gstins, ?string $primaryGst): void {
        $db->prepare('DELETE FROM client_gstins WHERE client_id = ?')->execute([$clientId]);
        if (empty($gstins)) return;

        $ins = $db->prepare('INSERT INTO client_gstins (client_id, gstin, state_code, trade_name, is_primary) VALUES (?,?,?,?,?)');
        foreach ($gstins as $row) {
            $ins->execute([
                $clientId,
                $row['gstin'],
                $row['state_code'],
                $row['trade_name'],
                $row['gstin'] === $primaryGst ? 1 : 0,
            ]);
        }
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
