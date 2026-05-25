<?php
class UserController {
    public static function index(): void {
        $user     = Middleware::requireAuth();
        $franchId = self::resolveScope($user);

        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT id, name, email, role, created_at FROM franchise_users WHERE franchise_id = ? ORDER BY FIELD(role,"franchise_admin","staff"), name');
        $stmt->execute([$franchId]);
        Response::success($stmt->fetchAll());
    }

    public static function store(): void {
        $user     = Middleware::requireAuth();
        $franchId = self::resolveScope($user);

        $data = Request::body();
        if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
            Response::error('name, email and password are required', 422);
        }
        if (strlen($data['password']) < 8) {
            Response::error('Password must be at least 8 characters', 422);
        }

        $role = $data['role'] ?? 'staff';
        if (!in_array($role, ['franchise_admin', 'staff'])) {
            Response::error('Invalid role', 422);
        }

        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT id FROM franchise_users WHERE email = ?');
        $stmt->execute([trim($data['email'])]);
        if ($stmt->fetch()) Response::error('Email already in use', 409);

        $hash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $db->prepare('INSERT INTO franchise_users (franchise_id, name, email, password_hash, role) VALUES (?,?,?,?,?)');
        $stmt->execute([$franchId, trim($data['name']), trim($data['email']), $hash, $role]);
        $newId = (int) $db->lastInsertId();

        $stmt = $db->prepare('SELECT id, name, email, role, created_at FROM franchise_users WHERE id = ?');
        $stmt->execute([$newId]);
        Response::success($stmt->fetch(), 'User created', 201);
    }

    public static function update(string $id): void {
        $user = Middleware::requireAuth();
        self::findAndAuthorize((int)$id, $user);

        $data   = Request::body();
        $sets   = [];
        $params = [];

        if (!empty($data['name'])) {
            $sets[]   = 'name = ?';
            $params[] = trim($data['name']);
        }
        if (!empty($data['role']) && in_array($data['role'], ['franchise_admin', 'staff'])) {
            if ((int)$id === (int)$user['user_id']) Response::error('Cannot change your own role', 422);
            $sets[]   = 'role = ?';
            $params[] = $data['role'];
        }
        if (!empty($data['password'])) {
            if (strlen($data['password']) < 8) Response::error('Password must be at least 8 characters', 422);
            $sets[]   = 'password_hash = ?';
            $params[] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        if (empty($sets)) Response::error('Nothing to update', 422);
        $params[] = (int)$id;
        $db = Database::getInstance();
        $db->prepare('UPDATE franchise_users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

        $stmt = $db->prepare('SELECT id, name, email, role, created_at FROM franchise_users WHERE id = ?');
        $stmt->execute([(int)$id]);
        Response::success($stmt->fetch(), 'User updated');
    }

    public static function destroy(string $id): void {
        $user = Middleware::requireAuth();
        if ((int)$id === (int)$user['user_id']) Response::error('Cannot delete your own account', 422);
        self::findAndAuthorize((int)$id, $user);

        $db = Database::getInstance();
        $db->prepare('DELETE FROM franchise_users WHERE id = ?')->execute([(int)$id]);
        Response::success(null, 'User removed');
    }

    public static function uploadAvatar(): void {
        $user = Middleware::requireAuth();

        if (empty($_FILES['avatar'])) Response::error('No file uploaded', 422);
        $file    = $_FILES['avatar'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo   = finfo_open(FILEINFO_MIME_TYPE);
        $mime    = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed)) Response::error('Invalid file type (jpeg/png/webp only)', 422);
        if ($file['size'] > 1024 * 1024)  Response::error('File too large (max 1 MB)', 422);

        $dir = UPLOAD_PATH . 'avatars/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'avatar_' . $user['user_id'] . '_' . time() . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) {
            Response::error('Upload failed', 500);
        }

        $avatarUrl = UPLOAD_URL_PREFIX . 'avatars/' . $filename;
        $db = Database::getInstance();
        $db->prepare('UPDATE franchise_users SET avatar_url = ? WHERE id = ?')
           ->execute([$avatarUrl, $user['user_id']]);

        Response::success(['avatar_url' => $avatarUrl], 'Avatar updated');
    }

    private static function resolveScope(array $user): int {
        if ($user['role'] === 'super_admin') {
            $fid = (int) Request::query('franchise_id', 0);
            if (!$fid) Response::error('franchise_id query param required for super_admin', 422);
            return $fid;
        }
        return (int) $user['franchise_id'];
    }

    private static function findAndAuthorize(int $id, array $user): array {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM franchise_users WHERE id = ?');
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!$target) Response::error('User not found', 404);
        if ($user['role'] !== 'super_admin' && (int)$target['franchise_id'] !== (int)$user['franchise_id']) {
            Response::error('Forbidden', 403);
        }
        return $target;
    }
}
