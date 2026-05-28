<?php

declare(strict_types=1);

final class Config
{
    private static array $values = [];

    public static function load(): void
    {
        if (self::$values !== []) {
            return;
        }

        $envPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
        if (is_file($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }

                [$key, $value] = explode('=', $line, 2);
                self::$values[trim($key)] = trim($value, " \t\n\r\0\x0B\"'");
            }
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        self::load();

        $envValue = getenv($key);
        if ($envValue !== false) {
            return $envValue;
        }

        return self::$values[$key] ?? $default;
    }

    public static function int(string $key, int $default): int
    {
        $value = self::get($key);
        return $value === null || $value === '' ? $default : (int) $value;
    }
}
