<?php
class FranchiseController {
    private static ?array $franchiseColumns = null;

    private static function franchiseColumns(): array {
        if (self::$franchiseColumns !== null) return self::$franchiseColumns;

        $db = Database::getInstance();
        $stmt = $db->query('SHOW COLUMNS FROM franchises');
        self::$franchiseColumns = array_map(static fn($row) => $row['Field'], $stmt->fetchAll());
        return self::$franchiseColumns;
    }

    private static function franchiseSelectColumns(string $alias = ''): string {
        $excluded = [
            'co_logo_blob',
            'co_logo_mime',
            'signed_seal_blob',
            'signed_seal_mime',
        ];
        $prefix = $alias !== '' ? $alias . '.' : '';
        $columns = array_filter(self::franchiseColumns(), static fn($column) => !in_array($column, $excluded, true));
        return implode(', ', array_map(static fn($column) => $prefix . '`' . $column . '`', $columns));
    }

    private static function ensureBrandingColumns(): void {
        $db = Database::getInstance();
        $columns = self::franchiseColumns();
        $definitions = [
            'co_logo_blob' => 'MEDIUMBLOB NULL',
            'co_logo_mime' => 'VARCHAR(100) NULL',
            'signed_seal_blob' => 'MEDIUMBLOB NULL',
            'signed_seal_mime' => 'VARCHAR(100) NULL',
        ];

        foreach ($definitions as $column => $definition) {
            if (!in_array($column, $columns, true)) {
                $db->exec("ALTER TABLE franchises ADD COLUMN `$column` $definition");
            }
        }
        self::$franchiseColumns = null;
    }

    private static function apiImageUrl(int $id, string $type): string {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
        $apiPos = strpos($uri, '/api/');
        $base = $apiPos !== false ? substr($uri, 0, $apiPos + 4) : '/api';
        return rtrim($base, '/') . '/franchises/' . $id . '/' . $type . '/image?v=' . time();
    }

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

    private static function compressedWebpUpload(array $file): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Response::error('Upload failed', 422);
        }

        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed, true)) {
            Response::error('Invalid file type. Upload JPG, PNG, or WebP.', 422);
        }
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            Response::error('File too large (max 2MB)', 422);
        }
        if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
            Response::error('Image compression requires PHP GD with WebP support enabled.', 500);
        }

        $sourceBytes = file_get_contents($file['tmp_name']);
        if ($sourceBytes === false) Response::error('Upload failed', 500);

        $source = @imagecreatefromstring($sourceBytes);
        if (!$source) Response::error('Could not read image', 422);

        $width = imagesx($source);
        $height = imagesy($source);
        if ($width < 1 || $height < 1 || ($width * $height) > 25000000) {
            imagedestroy($source);
            Response::error('Image dimensions are too large', 422);
        }

        $canvasSize = 1200;
        $padding = 80;
        $maxContentSize = $canvasSize - ($padding * 2);
        $scale = min(1, $maxContentSize / $width, $maxContentSize / $height);
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $targetX = (int) floor(($canvasSize - $targetWidth) / 2);
        $targetY = (int) floor(($canvasSize - $targetHeight) / 2);

        $target = imagecreatetruecolor($canvasSize, $canvasSize);
        $white = imagecolorallocate($target, 255, 255, 255);
        imagefilledrectangle($target, 0, 0, $canvasSize, $canvasSize, $white);
        imagealphablending($target, true);

        imagecopyresampled($target, $source, $targetX, $targetY, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        $ok = imagewebp($target, null, 82);
        $webpBytes = ob_get_clean();

        imagedestroy($source);
        imagedestroy($target);

        if (!$ok || !is_string($webpBytes) || $webpBytes === '') {
            Response::error('Could not compress image', 500);
        }

        return [
            'data' => $webpBytes,
            'mime' => 'image/webp',
        ];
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

        $columns = self::franchiseSelectColumns('f');
        $stmt = $db->prepare("SELECT $columns, (SELECT COUNT(*) FROM clients c WHERE c.franchise_id = f.id) AS client_count,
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
        if (!DistrictController::isValidCode((string) $data['district_code'])) {
            Response::error('Select a valid district code', 422);
        }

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
        $image = self::compressedWebpUpload($_FILES['logo']);

        $db = Database::getInstance();
        self::ensureBrandingColumns();
        $logoUrl = self::apiImageUrl((int)$id, 'logo');
        $stmt = $db->prepare('UPDATE franchises SET co_logo = ?, co_logo_blob = ?, co_logo_mime = ? WHERE id = ?');
        $stmt->bindValue(1, $logoUrl);
        $stmt->bindValue(2, $image['data'], PDO::PARAM_LOB);
        $stmt->bindValue(3, $image['mime']);
        $stmt->bindValue(4, (int)$id, PDO::PARAM_INT);
        $stmt->execute();

        Response::success(['logo_url' => $logoUrl], 'Logo uploaded');
    }

    public static function uploadSeal(string $id): void {
        $user = Middleware::requireAuth();
        if ($user['role'] !== 'super_admin' && (int)$user['franchise_id'] !== (int)$id) {
            Response::error('Forbidden', 403);
        }

        if (empty($_FILES['seal'])) Response::error('No file uploaded', 422);
        $image = self::compressedWebpUpload($_FILES['seal']);

        $db = Database::getInstance();
        self::ensureBrandingColumns();
        $sealUrl = self::apiImageUrl((int)$id, 'seal');
        $stmt = $db->prepare('UPDATE franchises SET signed_seal = ?, signed_seal_blob = ?, signed_seal_mime = ? WHERE id = ?');
        $stmt->bindValue(1, $sealUrl);
        $stmt->bindValue(2, $image['data'], PDO::PARAM_LOB);
        $stmt->bindValue(3, $image['mime']);
        $stmt->bindValue(4, (int)$id, PDO::PARAM_INT);
        $stmt->execute();

        Response::success(['seal_url' => $sealUrl], 'Signed seal uploaded');
    }

    public static function brandingImage(string $id, string $type): void {
        if (!in_array($type, ['logo', 'seal'], true)) {
            http_response_code(404);
            exit;
        }

        self::ensureBrandingColumns();
        $blobColumn = $type === 'logo' ? 'co_logo_blob' : 'signed_seal_blob';
        $mimeColumn = $type === 'logo' ? 'co_logo_mime' : 'signed_seal_mime';

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT `$blobColumn` AS image_blob, `$mimeColumn` AS image_mime FROM franchises WHERE id = ?");
        $stmt->execute([(int)$id]);
        $row = $stmt->fetch();

        if (!$row || empty($row['image_blob'])) {
            http_response_code(404);
            header_remove('Content-Type');
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Image not found';
            exit;
        }

        header_remove('Content-Type');
        header('Content-Type: ' . ($row['image_mime'] ?: 'image/png'));
        header('Cache-Control: public, max-age=31536000');
        echo $row['image_blob'];
        exit;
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
        $columns = self::franchiseSelectColumns();
        $stmt = $db->prepare("SELECT $columns FROM franchises WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch() ?: null;
        if ($row) {
            $row['co_logo'] = self::normalizeUploadUrl($row['co_logo'] ?? null);
            $row['signed_seal'] = self::normalizeUploadUrl($row['signed_seal'] ?? null);
        }
        return $row;
    }
}
