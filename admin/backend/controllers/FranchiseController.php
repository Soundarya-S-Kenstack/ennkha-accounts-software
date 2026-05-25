<?php
class FranchiseController {
    private static function normalizeUploadUrl(?string $url): ?string {
        $raw = trim((string)$url);
        if ($raw === '') return null;

        $path = parse_url($raw, PHP_URL_PATH) ?: $raw;
        $path = str_replace('\\', '/', $path);
        $rel  = ltrim($path, '/');
        $pos  = strripos($rel, 'uploads/');
        if ($pos === false) return $raw;

        $tail = ltrim(substr($rel, $pos + strlen('uploads/')), '/');
        return UPLOAD_URL_PREFIX . $tail;
    }

    public static function index(): void {
        $user   = Middleware::requireAuth();
        Middleware::requireSuperAdmin($user);

        $db     = Database::getInstance();
        $search = trim(Request::query('search', ''));
        $status = Request::query('status', '');
        $page   = max(1, (int) Request::query('page', 1));
        $limit  = min(100, max(10, (int) Request::query('limit', 20)));
        $offset = ($page - 1) * $limit;

        $where  = ['1=1'];
        $params = [];
        if ($search) {
            $where[]  = '(co_name LIKE ? OR franchise_code LIKE ? OR alpha_code LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($status) {
            $where[]  = 'status = ?';
            $params[] = $status;
        }
        $whereStr = implode(' AND ', $where);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM franchises WHERE $whereStr");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $db->prepare("SELECT f.*, (SELECT COUNT(*) FROM clients c WHERE c.franchise_id = f.id) AS client_count,
            (SELECT COALESCE(SUM(i.total_amount),0) FROM invoices i WHERE i.franchise_id = f.id AND i.payment_status = 'paid') AS total_revenue
            FROM franchises f WHERE $whereStr ORDER BY f.id ASC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            if (array_key_exists('co_logo', $row)) {
                $row['co_logo'] = self::normalizeUploadUrl($row['co_logo'] ?? null);
            }
            if (array_key_exists('signed_seal', $row)) {
                $row['signed_seal'] = self::normalizeUploadUrl($row['signed_seal'] ?? null);
            }
        }

        Response::paginated($rows, $total, $page, $limit);
    }

    public static function all(): void {
        $user = Middleware::requireAuth();
        $db   = Database::getInstance();
        $stmt = $db->query("SELECT id, co_name, co_logo, franchise_code, alpha_code, franchise_no, status FROM franchises WHERE status = 'active' ORDER BY co_name");
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['co_logo'] = self::normalizeUploadUrl($row['co_logo'] ?? null);
        }
        Response::success($rows);
    }

    public static function store(): void {
        $user = Middleware::requireAuth();
        Middleware::requireSuperAdmin($user);

        $data = Request::body();
        $errors = self::validate($data);
        if ($errors) Response::error('Validation failed', 422, $errors);

        $db = Database::getInstance();

        // Auto-generate franchise code
        $code = CodeGenerator::franchiseCode(
            $data['franchise_no'],
            $data['district_code'],
            $data['alpha_code'],
            $data['year_month']
        );

        // Check uniqueness
        $stmt = $db->prepare('SELECT id FROM franchises WHERE franchise_code = ?');
        $stmt->execute([$code]);
        if ($stmt->fetch()) Response::error('Franchise code already exists', 409);

        $stmt = $db->prepare('INSERT INTO franchises
            (franchise_no, co_name, email_preferred, district_code, alpha_code, `year_month`,
             franchise_code, bank_account_no, account_type, ifsc, branch, mobile_for_pay, status, address)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $data['franchise_no'],
            $data['co_name'],
            $data['email_preferred'] ?? null,
            $data['district_code'],
            strtoupper($data['alpha_code']),
            $data['year_month'],
            $code,
            $data['bank_account_no'] ?? null,
            $data['account_type'] ?? null,
            $data['ifsc'] ?? null,
            $data['branch'] ?? null,
            $data['mobile_for_pay'] ?? null,
            $data['status'] ?? 'active',
            $data['address'] ?? null,
        ]);

        $id = (int) $db->lastInsertId();
        $row = self::findById($id);
        Response::success($row, 'Franchise created', 201);
    }

    public static function show(string $id): void {
        $user = Middleware::requireAuth();
        if ($user['role'] !== 'super_admin' && (int)$user['franchise_id'] !== (int)$id) {
            Response::error('Forbidden', 403);
        }
        $franchise = self::findById((int) $id);
        if (!$franchise) Response::error('Franchise not found', 404);

        // Attach stats
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT COUNT(*) FROM clients WHERE franchise_id = ?');
        $stmt->execute([$id]);
        $franchise['client_count'] = (int) $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount),0) FROM invoices WHERE franchise_id = ? AND payment_status='paid'");
        $stmt->execute([$id]);
        $franchise['total_revenue'] = (float) $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM invoices WHERE franchise_id = ? AND payment_status='unpaid'");
        $stmt->execute([$id]);
        $franchise['unpaid_invoices'] = (int) $stmt->fetchColumn();

        Response::success($franchise);
    }

    public static function update(string $id): void {
        $user = Middleware::requireAuth();
        if ($user['role'] !== 'super_admin' && (int)$user['franchise_id'] !== (int)$id) {
            Response::error('Forbidden', 403);
        }
        $franchise = self::findById((int) $id);
        if (!$franchise) Response::error('Franchise not found', 404);

        $data   = Request::body();
        $db     = Database::getInstance();

        $fields = [
            'co_name','email_preferred','bank_account_no','account_holder_name','bank_name',
            'account_type','ifsc','branch','mobile_for_pay','upi_id','status','address',
            'gstin','brand_color','tagline','authorized_signatory','signatory_designation'
        ];
        $sets   = [];
        $params = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                $sets[]   = "$f = ?";
                $params[] = $data[$f];
            }
        }
        if (empty($sets)) Response::error('No fields to update', 422);
        $params[] = (int) $id;

        $db->prepare('UPDATE franchises SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
        Response::success(self::findById((int) $id), 'Franchise updated');
    }

    public static function uploadLogo(string $id): void {
        $user = Middleware::requireAuth();
        if ($user['role'] !== 'super_admin' && (int)$user['franchise_id'] !== (int)$id) {
            Response::error('Forbidden', 403);
        }

        if (empty($_FILES['logo'])) Response::error('No file uploaded', 422);
        $file = $_FILES['logo'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed)) Response::error('Invalid file type', 422);
        if ($file['size'] > 2 * 1024 * 1024) Response::error('File too large (max 2MB)', 422);

        $dir = UPLOAD_PATH . 'logos/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'logo_' . (int)$id . '_' . time() . '.' . $ext;
        $dest     = $dir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) Response::error('Upload failed', 500);

        $db = Database::getInstance();
        $db->prepare('UPDATE franchises SET co_logo = ? WHERE id = ?')->execute([UPLOAD_URL_PREFIX . 'logos/' . $filename, (int)$id]);
        Response::success(['logo_url' => UPLOAD_URL_PREFIX . 'logos/' . $filename], 'Logo uploaded');
    }

    public static function uploadSeal(string $id): void {
        $user = Middleware::requireAuth();
        if ($user['role'] !== 'super_admin' && (int)$user['franchise_id'] !== (int)$id) {
            Response::error('Forbidden', 403);
        }

        if (empty($_FILES['seal'])) Response::error('No file uploaded', 422);
        $file = $_FILES['seal'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed)) Response::error('Invalid file type', 422);
        if ($file['size'] > 2 * 1024 * 1024) Response::error('File too large (max 2MB)', 422);

        $dir = UPLOAD_PATH . 'seals/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'seal_' . (int)$id . '_' . time() . '.' . $ext;
        $dest     = $dir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) Response::error('Upload failed', 500);

        $sealUrl = UPLOAD_URL_PREFIX . 'seals/' . $filename;
        $db = Database::getInstance();
        $db->prepare('UPDATE franchises SET signed_seal = ? WHERE id = ?')->execute([$sealUrl, (int)$id]);
        Response::success(['seal_url' => $sealUrl], 'Signed seal uploaded');
    }

    public static function users(string $id): void {
        $user = Middleware::requireAuth();
        Middleware::requireSuperAdmin($user);
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT id, name, email, role, created_at FROM franchise_users WHERE franchise_id = ? ORDER BY role, name');
        $stmt->execute([(int)$id]);
        Response::success($stmt->fetchAll());
    }

    public static function createUser(string $franchiseId): void {
        $user = Middleware::requireAuth();
        Middleware::requireSuperAdmin($user);
        $data = Request::body();
        if (empty($data['name']) || empty($data['email']) || empty($data['password']) || empty($data['role'])) {
            Response::error('name, email, password, role required', 422);
        }
        if (!in_array($data['role'], ['franchise_admin', 'staff'])) {
            Response::error('Invalid role', 422);
        }
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT id FROM franchise_users WHERE email = ?');
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) Response::error('Email already in use', 409);

        $hash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $db->prepare('INSERT INTO franchise_users (franchise_id, name, email, password_hash, role) VALUES (?,?,?,?,?)');
        $stmt->execute([(int)$franchiseId, $data['name'], $data['email'], $hash, $data['role']]);
        Response::success(['id' => (int)$db->lastInsertId()], 'User created', 201);
    }

    public static function destroy(string $id): void {
        $user = Middleware::requireAuth();
        Middleware::requireSuperAdmin($user);

        $franchise = self::findById((int) $id);
        if (!$franchise) Response::error('Franchise not found', 404);

        $db = Database::getInstance();

        $stmt = $db->prepare('SELECT COUNT(*) FROM clients WHERE franchise_id = ?');
        $stmt->execute([(int)$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            Response::error('Cannot delete: franchise still has clients. Remove clients first.', 409);
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM invoices WHERE franchise_id = ?');
        $stmt->execute([(int)$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            Response::error('Cannot delete: franchise has invoices on record.', 409);
        }

        $db->prepare('DELETE FROM franchise_users WHERE franchise_id = ?')->execute([(int)$id]);
        $db->prepare('DELETE FROM franchises WHERE id = ?')->execute([(int)$id]);
        Response::success(null, 'Franchise deleted');
    }

    private static function validate(array $d): array {
        $errors = [];
        if (empty($d['franchise_no']))  $errors['franchise_no']  = 'Required';
        if (empty($d['co_name']))       $errors['co_name']       = 'Required';
        if (empty($d['district_code'])) $errors['district_code'] = 'Required';
        if (empty($d['alpha_code']))    $errors['alpha_code']    = 'Required (3 chars)';
        if (empty($d['year_month']))    $errors['year_month']    = 'Required (MMYY)';
        return $errors;
    }

    private static function findById(int $id): ?array {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM franchises WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch() ?: null;
        if ($row) {
            $row['co_logo'] = self::normalizeUploadUrl($row['co_logo'] ?? null);
            $row['signed_seal'] = self::normalizeUploadUrl($row['signed_seal'] ?? null);
        }
        return $row;
    }
}
