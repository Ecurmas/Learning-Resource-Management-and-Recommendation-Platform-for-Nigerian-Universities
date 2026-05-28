<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/Config.php';

final class RateLimiter
{
    public static function enforce(string $bucket, int $limitPerMinute): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $minute = gmdate('YmdHi');
        $key = hash('sha256', $bucket . '|' . $ip . '|' . $minute);
        $dir = dirname(__DIR__) . '/storage/rate_limits';

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $file = $dir . DIRECTORY_SEPARATOR . $key . '.txt';
        $count = is_file($file) ? (int) file_get_contents($file) : 0;

        if ($count >= $limitPerMinute) {
            Http::json(['error' => 'Rate limit exceeded. Please wait and try again.'], 429);
        }

        file_put_contents($file, (string) ($count + 1), LOCK_EX);
    }
}
