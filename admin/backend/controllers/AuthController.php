<?php
class AuthController {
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

    private static function brandingLogo(?string $companyLogo, ?string $avatarUrl = null): ?string {
        return self::normalizeUploadUrl($companyLogo) ?? self::normalizeUploadUrl($avatarUrl);
    }

    public static function login(): void {
        $data  = Request::body();
        $email = trim($data['email'] ?? '');
        $pass  = $data['password'] ?? '';

        if (!$email || !$pass) {
            Response::error('Email and password are required', 422);
        }

        $db = Database::getInstance();

        $stmt = $db->prepare('SELECT fu.*, f.franchise_no, f.alpha_code, f.co_name, f.co_logo FROM franchise_users fu JOIN franchises f ON f.id = fu.franchise_id WHERE fu.email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($pass, $user['password_hash'])) {
            Response::error('Invalid email or password', 401);
        }

        $token = Auth::encode([
            'user_id'      => $user['id'],
            'franchise_id' => $user['franchise_id'],
            'role'         => $user['role'],
            'name'         => $user['name'],
            'alpha_code'   => $user['alpha_code'],
        ]);

        Response::success([
            'token' => $token,
            'user'  => [
                'id'             => $user['id'],
                'name'           => $user['name'],
                'email'          => $user['email'],
                'role'           => $user['role'],
                'franchise_id'    => $user['franchise_id'],
                'franchise_name'  => $user['co_name'],
                'alpha_code'      => $user['alpha_code'],
                'franchise_logo'  => self::brandingLogo($user['co_logo'] ?? null, $user['avatar_url'] ?? null),
                'avatar_url'      => $user['avatar_url'] ?? null,
            ],
        ], 'Login successful');
    }

    public static function me(): void {
        $user = Middleware::requireAuth();
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT fu.id, fu.name, fu.email, fu.role, fu.franchise_id, fu.avatar_url, fu.created_at, f.co_name, f.franchise_code, f.alpha_code, f.co_logo FROM franchise_users fu JOIN franchises f ON f.id = fu.franchise_id WHERE fu.id = ?');
        $stmt->execute([$user['user_id']]);
        $data = $stmt->fetch();
        if (!$data) Response::error('User not found', 404);
        $data['co_logo'] = self::normalizeUploadUrl($data['co_logo'] ?? null);
        $data['franchise_logo'] = self::brandingLogo($data['co_logo'] ?? null, $data['avatar_url'] ?? null);
        Response::success($data);
    }

    public static function updateMe(): void {
        $user = Middleware::requireAuth();
        $data = Request::body();

        $name  = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');

        if (!$name || !$email) {
            Response::error('Name and email are required', 422);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('Enter a valid email address', 422);
        }

        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT id FROM franchise_users WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $user['user_id']]);
        if ($stmt->fetch()) {
            Response::error('Email already in use', 409);
        }

        $db->prepare('UPDATE franchise_users SET name = ?, email = ? WHERE id = ?')
           ->execute([$name, $email, $user['user_id']]);

        $stmt = $db->prepare('SELECT fu.id, fu.name, fu.email, fu.role, fu.franchise_id, fu.avatar_url, fu.created_at, f.co_name, f.franchise_code, f.alpha_code, f.co_logo FROM franchise_users fu JOIN franchises f ON f.id = fu.franchise_id WHERE fu.id = ?');
        $stmt->execute([$user['user_id']]);
        $profile = $stmt->fetch();
        if (!$profile) Response::error('User not found', 404);

        Response::success([
            'id'             => $profile['id'],
            'name'           => $profile['name'],
            'email'          => $profile['email'],
            'role'           => $profile['role'],
            'franchise_id'   => $profile['franchise_id'],
            'franchise_name' => $profile['co_name'],
            'alpha_code'     => $profile['alpha_code'],
            'franchise_logo' => self::brandingLogo($profile['co_logo'] ?? null, $profile['avatar_url'] ?? null),
            'avatar_url'     => $profile['avatar_url'] ?? null,
        ], 'Profile updated');
    }

    public static function changePassword(): void {
        $user     = Middleware::requireAuth();
        $data     = Request::body();
        $current  = $data['current_password'] ?? '';
        $newPass  = $data['new_password'] ?? '';

        if (!$current || !$newPass) Response::error('Both passwords required', 422);
        if (strlen($newPass) < 8) Response::error('New password must be at least 8 characters', 422);

        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT password_hash FROM franchise_users WHERE id = ?');
        $stmt->execute([$user['user_id']]);
        $row  = $stmt->fetch();

        if (!$row || !password_verify($current, $row['password_hash'])) {
            Response::error('Current password is incorrect', 401);
        }

        $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->prepare('UPDATE franchise_users SET password_hash = ? WHERE id = ?')->execute([$hash, $user['user_id']]);
        Response::success(null, 'Password changed successfully');
    }
}
