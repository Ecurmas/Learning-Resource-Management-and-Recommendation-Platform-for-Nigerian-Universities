<?php

declare(strict_types=1);

final class Http
{
    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function body(): array
    {
        $raw = file_get_contents('php://input') ?: '';
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            self::json(['error' => 'Invalid JSON request body.'], 400);
        }

        return $decoded;
    }

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function path(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $path = $uri;

        foreach (['/auth/signup', '/auth/login', '/auth/logout', '/auth/me', '/recommend', '/profile', '/staff/analytics', '/admin/resources', '/admin/logs', '/admin/students'] as $endpoint) {
            $position = strpos($uri, $endpoint);
            if ($position !== false) {
                return '/' . trim(substr($uri, $position), '/');
            }
        }

        if ($script !== '' && str_starts_with($uri, $script)) {
            $path = substr($uri, strlen($script));
        } else {
            $prefix = rtrim(dirname($script), '/');
            if ($prefix !== '' && $prefix !== '/' && str_starts_with($uri, $prefix)) {
                $path = substr($uri, strlen($prefix));
            }
        }

        return '/' . trim($path, '/');
    }
}
