<?php
class Response {
    public static function json(mixed $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(mixed $data = null, string $message = 'OK', int $code = 200): void {
        $payload = ['success' => true, 'message' => $message];
        if ($data !== null) $payload['data'] = $data;
        self::json($payload, $code);
    }

    public static function error(string $message, int $code = 400, array $errors = []): void {
        $payload = ['success' => false, 'error' => $message];
        if (!empty($errors)) $payload['errors'] = $errors;
        self::json($payload, $code);
    }

    public static function paginated(array $items, int $total, int $page, int $perPage): void {
        self::json([
            'success' => true,
            'data'    => $items,
            'meta'    => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ]);
    }
}
