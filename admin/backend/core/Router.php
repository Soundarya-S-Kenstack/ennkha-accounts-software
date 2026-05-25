<?php
class Router {
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void {
        $this->routes[] = compact('method', 'path', 'handler');
    }

    public function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        if (strpos($uri, '/api/') !== false) {
            $uri = '/' . ltrim(substr($uri, strpos($uri, '/api/') + 4), '/');
        } else {
            $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
            $uri  = substr($uri, strlen($base)) ?: '/';
        }

        $uri = '/' . ltrim(preg_replace('/^\/api/', '', $uri), '/');

        foreach ($this->routes as $route) {
            $pattern = '#^' . preg_replace('#\{[^/]+\}#', '([^/]+)', $route['path']) . '$#';
            if ($route['method'] === $method && preg_match($pattern, $uri, $m)) {
                array_shift($m);
                call_user_func_array($route['handler'], $m);
                return;
            }
        }

        http_response_code(404);
        echo json_encode(['error' => 'Not Found', 'path' => $uri]);
    }
}
