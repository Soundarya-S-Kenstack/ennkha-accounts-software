<?php
class Request {
    private static ?array $body = null;

    public static function body(): array {
        if (self::$body === null) {
            $raw = file_get_contents('php://input');
            self::$body = json_decode($raw, true) ?? [];
        }
        return self::$body;
    }

    public static function get(string $key, mixed $default = null): mixed {
        return self::body()[$key] ?? $default;
    }

    public static function query(string $key, mixed $default = null): mixed {
        return $_GET[$key] ?? $default;
    }

    public static function bearerToken(): string {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';
        if (!$header) {
            $all    = function_exists('getallheaders') ? getallheaders() : [];
            $header = $all['Authorization'] ?? $all['authorization'] ?? '';
        }
        if (preg_match('/Bearer\s+(.*)$/i', $header, $m)) {
            return $m[1];
        }
        return '';
    }

    public static function ip(): string {
        return $_SERVER['HTTP_X_FORWARDED_FOR']
            ?? $_SERVER['HTTP_X_REAL_IP']
            ?? $_SERVER['REMOTE_ADDR']
            ?? '0.0.0.0';
    }
}
